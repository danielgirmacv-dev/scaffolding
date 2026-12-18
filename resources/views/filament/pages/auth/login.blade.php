<x-filament-panels::page.simple>
    <style>
        /* Match EEIG Scaffolding Enterprise aesthetic on /admin/login */
        .fi-simple-layout {
            background: radial-gradient(circle at 15% 15%, rgba(99, 102, 241, 0.14), transparent 45%),
                        radial-gradient(circle at 85% 85%, rgba(16, 185, 129, 0.12), transparent 45%),
                        linear-gradient(135deg, #f8fafc 0%, #eef2ff 50%, #ecfdf5 100%) !important;
        }
        .dark .fi-simple-layout {
            background: radial-gradient(circle at 15% 15%, rgba(99, 102, 241, 0.22), transparent 45%),
                        radial-gradient(circle at 85% 85%, rgba(16, 185, 129, 0.16), transparent 45%),
                        linear-gradient(135deg, #0b0f19 0%, #111827 55%, #1e1b4b 100%) !important;
        }
        .fi-simple-main {
            border-radius: 1.15rem !important;
            border: 1px solid rgba(99, 102, 241, 0.18) !important;
            box-shadow: 0 20px 45px -15px rgba(15, 23, 42, 0.18) !important;
            overflow: hidden;
            padding: 0 !important;
            max-width: 29rem !important;
        }
        .dark .fi-simple-main {
            background: #111827 !important;
            border-color: rgba(99, 102, 241, 0.35) !important;
            box-shadow: 0 24px 50px -12px rgba(0, 0, 0, 0.65) !important;
        }
        .fi-simple-header {
            display: none !important;
        }
        .eeig-login-banner {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 55%, #312e81 100%);
            color: #ffffff;
            padding: 1.75rem 2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }
        .eeig-login-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.28rem 0.75rem;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #c7d2fe;
            margin-bottom: 0.9rem;
        }
        .eeig-login-brand {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .eeig-login-icon {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 0.75rem;
            background: linear-gradient(135deg, #6366f1, #10b981);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 6px 18px rgba(99, 102, 241, 0.45);
        }
        .eeig-login-title {
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.25;
            color: #ffffff;
            margin: 0;
        }
        .eeig-login-sub {
            font-size: 0.8rem;
            color: #c7d2fe;
            margin: 0.2rem 0 0;
        }
        .eeig-login-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 1rem;
        }
        .eeig-login-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.7rem;
            font-weight: 600;
            color: #e2e8f0;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 9999px;
            padding: 0.22rem 0.65rem;
        }
        .eeig-login-body {
            padding: 1.75rem 2rem 1.85rem;
        }
        .eeig-login-footer {
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(148, 163, 184, 0.22);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            font-size: 0.75rem;
            color: #64748b;
        }
        .dark .eeig-login-footer {
            color: #94a3b8;
            border-top-color: rgba(148, 163, 184, 0.16);
        }
        .eeig-viewer-link {
            font-weight: 600;
            color: #4f46e5;
            text-decoration: none;
        }
        .eeig-viewer-link:hover {
            text-decoration: underline;
        }
        .dark .eeig-viewer-link {
            color: #818cf8;
        }
    </style>

    <div class="eeig-login-banner">
        <div class="eeig-login-badge">
            <span style="width: 0.45rem; height: 0.45rem; border-radius: 9999px; background: #34d399; box-shadow: 0 0 8px #34d399;"></span>
            EEIG / EEC Enterprise Portal
        </div>

        <div class="eeig-login-brand">
            <div class="eeig-login-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
            </div>
            <div>
                <h1 class="eeig-login-title">{{ $this->getHeading() }}</h1>
                <p class="eeig-login-sub">{{ $this->getSubheading() }}</p>
            </div>
        </div>

        <div class="eeig-login-pills">
            <span class="eeig-login-pill">Inventory &amp; Transfers</span>
            <span class="eeig-login-pill">4-Yr Asset Costing</span>
            <span class="eeig-login-pill">COST Summary</span>
        </div>
    </div>

    <div class="eeig-login-body">
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, scopes: $this->getRenderHookScopes()) }}

        <x-filament-panels::form id="form" wire:submit="authenticate">
            {{ $this->form }}

            <x-filament-panels::form.actions
                :actions="$this->getCachedFormActions()"
                :full-width="$this->hasFullWidthFormActions()"
            />
        </x-filament-panels::form>

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, scopes: $this->getRenderHookScopes()) }}

        <div class="eeig-login-footer">
            <span>Role-based access control</span>
            <a href="{{ route('dashboard') }}" class="eeig-viewer-link">
                Open Viewer Dashboard &rarr;
            </a>
        </div>
    </div>
</x-filament-panels::page.simple>
