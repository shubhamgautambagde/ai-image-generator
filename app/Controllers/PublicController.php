<?php
class PublicController extends Controller
{
    public function home(): void
    {
        $planRepo = new PlanRepository();
        $this->view('public/home', [
            'title' => 'Create original images from prompts — PixelForge',
            'plans' => $planRepo->all(true),
            'metaDescription' => 'Prompt-based image generation with private galleries, favorites, variations and credit plans.',
        ]);
    }

    public function features(): void
    {
        $this->view('public/features', [
            'title' => 'Features — PixelForge',
            'metaDescription' => 'Prompt composer, style and aspect controls, generation queue, private galleries, variations and moderation.',
        ]);
    }

    public function pricing(): void
    {
        $this->view('public/pricing', [
            'title' => 'Pricing — PixelForge',
            'plans' => (new BillingService())->plansPublic(),
            'metaDescription' => 'Free starter credits plus transparent credit plans; prices configurable by the site owner.',
        ]);
    }

    public function faq(): void
    {
        $this->view('public/faq', ['title' => 'FAQ — PixelForge', 'metaDescription' => 'Common questions about credits, privacy, providers and downloads.']);
    }

    public function contact(): void
    {
        $this->view('public/contact', ['title' => 'Contact — PixelForge']);
    }

    public function submitContact(Request $request): void
    {
        $limiterKey = 'contact:' . $request->ip();
        if (RateLimiter::tooMany($limiterKey, 5, 600)) {
            Flash::add('error', 'Too many messages. Please try again later.');
            Response::redirect(route('contact'));
        }
        $v = Validator::make($request->input() ?: [], [
            'name'    => 'required|max:120',
            'email'   => 'required|email',
            'message' => 'required|min:10|max:2000',
        ])->validate();
        if ($v->fails()) {
            RateLimiter::hit($limiterKey);
            Flash::add('error', $v->firstError());
            $this->keepOld($request->input());
            Response::redirect(route('contact'));
        }
        RateLimiter::reset($limiterKey);
        $data = $v->safe(['name', 'email', 'message']);
        Mailer::send(
            (string)Config::get('app.support_email', 'support@example.test'),
            'Contact form: ' . $data['name'],
            "From: {$data['name']} <{$data['email']}>\n\n{$data['message']}\n\nIP: " . $request->ip()
        );
        AuditService::log('contact.submit', 'contact', null, ['email' => $data['email']]);
        Flash::add('success', 'Thanks — your message has been queued. We reply to the address you provided.');
        Response::redirect(route('contact'));
    }

    public function privacy(): void
    {
        $this->view('public/privacy', ['title' => 'Privacy policy (draft for owner review)']);
    }

    public function terms(): void
    {
        $this->view('public/terms', ['title' => 'Terms of service (draft for owner review)']);
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $base = rtrim((string)Config::get('app.url'), '/');
        echo "User-agent: *\nDisallow: /admin\nDisallow: /dashboard\nDisallow: /studio\nDisallow: /gallery\nDisallow: /jobs\nDisallow: /billing\nDisallow: /account\nAllow: /\n\nSitemap: {$base}/sitemap.xml\n";
        exit;
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $base = rtrim((string)Config::get('app.url'), '/');
        $urls = ['/', '/features', '/pricing', '/faq', '/contact', '/privacy', '/terms'];
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            echo "  <url><loc>{$base}{$u}</loc><changefreq>monthly</changefreq></url>\n";
        }
        echo "</urlset>\n";
        exit;
    }
}
