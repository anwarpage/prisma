<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('PRISMA — BPS Kab. Banjar')
            ->brandLogo(fn () => view('components.filament-brand'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.svg'))
            ->font('Plus Jakarta Sans')
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::hex('#005596'),
                'success' => Color::hex('#6CBE45'),
                'warning' => Color::hex('#F7941E'),
                'info' => Color::hex('#0093DD'),
                'danger' => Color::hex('#DC2626'),
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('Manajemen Magang'),
                NavigationGroup::make('Arsip & Evaluasi'),
                NavigationGroup::make('Master Data BPS'),
            ])
            ->navigationItems([
                NavigationItem::make('Peserta Magang')
                    ->url('/admin')
                    ->icon('heroicon-o-users')
                    ->group('Manajemen Magang')
                    ->sort(1),
                NavigationItem::make('Kuota & Pembimbing')
                    ->url('/admin')
                    ->icon('heroicon-o-user-group')
                    ->group('Manajemen Magang')
                    ->sort(2),
                NavigationItem::make('Brankas Surat PDF')
                    ->url('/admin')
                    ->icon('heroicon-o-document-text')
                    ->group('Arsip & Evaluasi')
                    ->sort(3),
                NavigationItem::make('Blind Review 2 Arah')
                    ->url('/admin')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->group('Arsip & Evaluasi')
                    ->sort(4),
                NavigationItem::make('Kampus & Jurusan')
                    ->url('/admin')
                    ->icon('heroicon-o-academic-cap')
                    ->group('Master Data BPS')
                    ->sort(5),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('
                    <style>
                        /* Be Confidency clean card & soft sidebar aesthetic for BPS PRISMA */
                        .fi-body { background-color: #F8FAFC !important; }
                        .fi-sidebar { background-color: #FFFFFF !important; border-right: 1px solid #E2E8F0 !important; }
                        .fi-topbar nav { background-color: #FFFFFF !important; border-bottom: 1px solid #E2E8F0 !important; }
                        .fi-sidebar-item-active > a { background-color: #F1F5F9 !important; border-radius: 0.75rem !important; font-weight: 600 !important; }
                        .fi-section, .fi-wi-stats-overview-stat, .fi-ta-ctn {
                            border-radius: 1rem !important;
                            border: 1px solid #E2E8F0 !important;
                            box-shadow: 0 1px 2px 0 rgba(15, 23, 42, 0.03) !important;
                        }
                        .fi-btn-color-primary {
                            border-radius: 9999px !important;
                            background: linear-gradient(180deg, #0066B3 0%, #005596 100%) !important;
                        }
                    </style>
                ')
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
