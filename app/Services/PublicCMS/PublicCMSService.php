<?php

namespace App\Services\PublicCMS;

use App\Mail\ContactFormSubmitted;
use App\Models\AboutSection;
use App\Models\Category;
use App\Models\ContactSection;
use App\Models\ContactSubmission;
use App\Models\FooterContact;
use App\Models\FooterSocialLink;
use App\Models\HeroSection;
use App\Models\ProcessSection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\Project;
use App\Models\ProjectsSection;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicesSection;
use App\Models\SiteMetadata;
use App\Models\ValuesSection;

class PublicCMSService
{
    public function getHomeData()
    {
        return [
            // Site Metadata with all media info (logo and favicon)
            'site_metadata' => SiteMetadata::with(['logo', 'favicon'])->first() ?? [
                'id' => null,
                'name' => '',
                'description' => '',
                'keywords' => '',
                'logo' => [
                    'id' => null,
                    'path' => '',
                    'url' => '',
                    'alt_text' => '',
                    'title' => '',
                ],
                'favicon' => [
                    'id' => null,
                    'path' => '',
                    'url' => '',
                    'alt_text' => '',
                    'title' => '',
                ],
            ],

            // Footer with all contact and social link data
            'footer' => [
                'contact' => FooterContact::first() ?? [
                    'phone' => '',
                    'whatsapp' => '',
                    'email' => '',
                    'address' => '',
                ],
                'social_links' => FooterSocialLink::all() ?? [],
            ],

            // Hero Section with media details
            'hero' => HeroSection::with('media.media')->first() ?? [
                'title' => '',
                'subtitle' => '',
                'button' => [
                    'text' => '',
                    'link' => '',
                ],
                'media' => HeroSection::first()->media->map(function ($media) {
                    return [
                        'id' => $media->id,
                        'path' => $media->path,
                        'url' => url('storage/'.$media->path),
                        'alt_text' => $media->alt_text,
                        'title' => $media->title,
                    ];
                }),
            ],

            // Projects Section (map data for each project)
            'projects_section' => [
                'projects_section' => ProjectsSection::first(),
                'projects' => Project::with('category', 'images.media')->ordered()->get(),
            ],

            // Services Section with image data (all media info)
            'services_section' => [
                'services_section' => ServicesSection::with('image')->first(),
                'services' => Service::with('image')->get(),
            ],

            // Values Section with all values included
            'values_section' => ValuesSection::with('values.media')->first() ?? [
                'id' => null,
                'title' => '',
                'values' => [],
            ],

            // Process Section with image data (all media info)
            'process_section' => ProcessSection::with('image', 'steps')->first() ?? [
                'title' => '',
                'image' => [
                    'id' => null,
                    'path' => '',
                    'url' => '',
                    'alt_text' => '',
                    'title' => '',
                ],
            ],

            // About Section with image data (all media info)
            'about_section' => AboutSection::with('image')->first() ?? [
                'title' => '',
                'description' => '',
                'image' => [
                    'id' => null,
                    'path' => '',
                    'url' => '',
                    'alt_text' => '',
                    'title' => '',
                ],
            ],

            // Contact Section data
            'contact_section' => ContactSection::first() ?? [
                'title' => '',
                'subtitle' => '',
            ],
        ];
    }

    // Method to get all categories
    public function getCategories()
    {
        return Category::all();
    }

    // Method to get paginated projects
    public function getProjects()
    {
        return Project::ordered()->paginate(5);
    }

    // Method to get projects by category slug
    public function getProjectsByCategory($slug)
    {
        $projects = Project::whereHas('category', function ($query) use ($slug) {
            $query->where('slug', $slug);
        })->ordered()->get();
        if (! $projects || $projects->isEmpty()) {
            $message = 'No projects found for category: '.$slug.'. Please check the category slug and try again.';
            $code = 404;

            return ['data' => null, 'message' => $message, 'code' => $code];
        }

        return ['data' => $projects, 'message' => 'Projects fetched successfully', 'code' => 200];
    }

    // Method to get a single project by slug
    public function getProjectBySlug($slug)
    {
        $projects = Project::with(['images', 'category'])
            ->where('slug', $slug)
            ->first();
        if (! $projects) {
            $message = 'No projects found for project slug: '.$slug.'. Please check the project slug and try again.';
            $code = 404;

            return ['data' => null, 'message' => $message, 'code' => $code];
        }
        $projectData = [
            'title' => $projects->title,
            'description' => $projects->description,
            'content' => $projects->content,
            'category' => $projects->category, // Return the full category relationship
            'featured' => $projects->featured,
            'published_at' => $projects->published_at,
            'images' => $projects->images->map(function ($image) {
                return [
                    'id' => $image->id,
                    'media' => $image->media,  // Return full media details
                    'previous_image_id' => $image->previous_image_id,  // Include previous image relation
                    'sort_order' => $image->sort_order,
                    'caption' => $image->caption,
                ];
            }),
        ];

        return ['data' => $projectData, 'message' => 'Projects fetched successfully', 'code' => 200];
    }

    // Method to get paginated services
    public function getServices($type = null)
    {
        $section = ServicesSection::with('image')->first() ?? [
            'title' => '',
            'description' => '',
            'image' => [
                'id' => null,
                'path' => '',
                'url' => '',
                'alt_text' => '',
                'title' => '',
            ],
            'button_text' => '',
        ];

        // Get the paginated list of services, optionally filtered by type
        $query = Service::with('image')->latest();
        if ($type) {
            $query->where('type', $type);
        }
        $services = $query->paginate(100);

        // Return the response with the required structure
        return [
            'success' => true,
            'data' => [
                'section' => $section,
                'services' => $services,
            ],
            'message' => 'Services fetched successfully',
            'code' => 200,
        ];
    }

    public function getServiceCategories()
    {
        $categories = ServiceCategory::orderByRaw("FIELD(`key`, 'general', 'design')")->get();

        return [
            'data'    => $categories,
            'message' => 'Service categories retrieved successfully',
            'code'    => 200,
        ];
    }

    // Method to handle contact form submission
    public function submitContactForm($request)
    {
        // Here you can store the data to a ContactSubmission model or send an email
        $ipAddress = $request->ip(); // This will automatically capture the client's IP address
        $userAgent = $request->header('User-Agent'); // Capture the user agent

        // Create a new contact submission
        $contactSubmission = ContactSubmission::create([
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'project_details' => $request->project_details,
            'ip_address' => $ipAddress ?? null,
            'user_agent' => $userAgent ?? null,
        ]);

        // Notify the CVG team — a mail failure must never break the submission
        // itself, since the record is already safely saved above.
        try {
            Mail::to('constructioncvg@gmail.com')->send(new ContactFormSubmitted($contactSubmission));
        } catch (\Throwable $e) {
            Log::error('Failed to send contact form notification email', [
                'submission_id' => $contactSubmission->id,
                'error' => $e->getMessage(),
            ]);
        }

        return ['data' => $contactSubmission, 'message' => 'Contact form submitted successfully'];
    }
}
