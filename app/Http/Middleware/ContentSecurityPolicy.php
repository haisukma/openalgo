<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ContentSecurityPolicy
{
    /**
     * Set the Content-Security-Policy header
     * to prevent loading of scripts from unauthorized sources.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $directives = [
            "default-src" => ["'self'"],
            "script-src"  => ["'self'", "'unsafe-inline'"],
            "style-src"   => ["'self'", "'unsafe-inline'", "https://fonts.googleapis.com"],
            "font-src"    => ["'self'", "https://fonts.gstatic.com"],
            "img-src"     => ["'self'", "data:"],
            "connect-src" => ["'self'", "https://www.alphavantage.co"],
            "frame-src"   => ["'self'"],
        ];
            if (captchaSettings()['cloudflare_recaptcha'] === 'on') {
                $directives['script-src'][]  = "https://challenges.cloudflare.com";
                $directives['frame-src'][]   = "https://challenges.cloudflare.com";
                $directives['connect-src'][] = "https://challenges.cloudflare.com";
            } elseif (captchaSettings()['google_recaptcha'] === 'on') {
                $directives['script-src'][] = "https://www.google.com";
                $directives['script-src'][] = "https://www.gstatic.com";
                $directives['frame-src'][]  = "https://www.google.com";
                $directives['connect-src'][] = "https://www.google.com";
            }
                $headerValue = collect($directives)
                    ->map(fn($sources, $directive) => $directive . ' ' . implode(' ', $sources) . ';')
                    ->implode(' ');
                $response->headers->set('Content-Security-Policy', $headerValue);
                    return $response;
    }
}
