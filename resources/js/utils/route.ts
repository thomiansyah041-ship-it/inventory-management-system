/**
 * Simple route helper for Laravel routes
 * TODO: Replace this with proper wayfinder generated routes
 */
export const route = (name: string, params?: Record<string, any>): string => {
    const routes: Record<string, string> = {
        // Home & Dashboard
        home: '/',
        dashboard: '/dashboard',

        // Products routes
        'products.index': '/products',
        'products.store': '/products',
        'products.show': '/products/{product}',
        'products.edit': '/products/{product}/edit',
        'products.update': '/products/{product}',
        'products.destroy': '/products/{product}',
        'products.change-condition': '/products/change-condition',
        'products.adjust-condition-quantity':
            '/products/adjust-condition-quantity',

        // Brands routes
        'brands.index': '/brands',
        'brands.store': '/brands',
        'brands.show': '/brands/{brand}',
        'brands.edit': '/brands/{brand}/edit',
        'brands.update': '/brands/{brand}',
        'brands.destroy': '/brands/{brand}',

        // Categories routes
        'categories.index': '/categories',
        'categories.store': '/categories',
        'categories.show': '/categories/{category}',
        'categories.edit': '/categories/{category}/edit',
        'categories.update': '/categories/{category}',
        'categories.destroy': '/categories/{category}',

        // Staff routes
        'staff.index': '/staff',
        'staff.store': '/staff',
        'staff.show': '/staff/{staff}',
        'staff.edit': '/staff/{staff}/edit',
        'staff.update': '/staff/{staff}',
        'staff.destroy': '/staff/{staff}',
        'staff.reset-password': '/staff/{staff}/reset-password',
        'staff.toggle-status': '/staff/{staff}/toggle-status',

        // Locations routes
        'locations.index': '/locations',
        'locations.store': '/locations',
        'locations.show': '/locations/{location}',
        'locations.edit': '/locations/{location}/edit',
        'locations.update': '/locations/{location}',
        'locations.destroy': '/locations/{location}',

        // Borrowers routes
        'borrowers.index': '/borrowers',
        'borrowers.store': '/borrowers',
        'borrowers.show': '/borrowers/{borrower}',
        'borrowers.edit': '/borrowers/{borrower}/edit',
        'borrowers.update': '/borrowers/{borrower}',
        'borrowers.destroy': '/borrowers/{borrower}',

        // Loans routes
        'loans.index': '/loans',
        'loans.store': '/loans',
        'loans.return': '/loans/{loan}/return',
        'loans.destroy': '/loans/{loan}',

        // Scanner
        scanner: '/scanner',
        'transactions.store': '/transactions',
        'api.product.lookup': '/api/product-lookup/{sku}',

        // Reports
        'reports.mutations': '/reports/mutations',
        'reports.mutations.export': '/reports/mutations/export',

        // Profile & Settings
        'profile.edit': '/profile',
        'profile.update': '/profile',
        'profile.destroy': '/profile',
        'settings.index': '/settings',
        'settings.profile': '/settings/profile',
        'settings.password': '/settings/password',

        // Print label route
        'products.label': '/products/{product}/label',

        // Auth routes
        login: '/login',
        logout: '/logout',
        register: '/register',
    };

    let url = routes[name];

    if (!url) {
        console.warn(`Route '${name}' not found, returning name as fallback`);
        return name;
    }

    // Replace route parameters
    if (params) {
        Object.keys(params).forEach((key) => {
            const placeholder = `{${key}}`;
            console.log(
                `Replacing ${placeholder} with ${params[key]} in URL: ${url}`,
            );
            url = url.replace(placeholder, params[key]);
        });
    }

    console.log(`Final URL for route '${name}':`, url);
    return url;
};

// Export individual route functions for compatibility
export const home = () => route('home');
export const dashboard = () => route('dashboard');

// Settings route helpers
export const settings = () => route('settings.index');
export const settingsProfile = () => route('settings.profile');
export const settingsPassword = () => route('settings.password');

export default route;
