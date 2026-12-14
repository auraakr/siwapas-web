import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import PublicLayout from '@/layouts/public-layout';
import SiteLayout from '@/layouts/site-layout';
import SettingsLayout from '@/layouts/settings/layout';

void createInertiaApp({
    // The site name comes from the server, not from a build-time variable.
    title: (title, page) => {
        const siteName = page.props.siteName as string;

        return title && title !== siteName
            ? `${title} - ${siteName}`
            : siteName;
    },
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return SiteLayout;
            case name.startsWith('site/'):
                return SiteLayout;
            case name.startsWith('public/'):
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
