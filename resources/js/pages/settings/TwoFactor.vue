<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/AppLayout.vue';
import { settings } from '@/utils/route';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Key, Shield, Smartphone } from 'lucide-vue-next';
import { ref } from 'vue';

defineOptions({
    layout: AppLayout,
});

const twoFactorEnabled = ref(false);

const breadcrumbs = [
    {
        title: 'Settings',
        href: settings(),
    },
    {
        title: 'Two-Factor Authentication',
        href: '/settings/two-factor',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Two-Factor Authentication" />

        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center space-x-4">
                <Link
                    :href="settings()"
                    class="text-gray-500 hover:text-gray-700"
                >
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <div class="flex items-center space-x-2">
                    <Shield class="h-6 w-6 text-gray-600" />
                    <h1 class="text-2xl font-bold text-gray-900">
                        Two-Factor Authentication
                    </h1>
                </div>
            </div>

            <!-- 2FA Status -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center space-x-2">
                        <Shield class="h-5 w-5" />
                        <span>Security Status</span>
                    </CardTitle>
                    <CardDescription>
                        Add an extra layer of security to your account with
                        two-factor authentication.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="flex items-center justify-between">
                        <div class="space-y-1">
                            <p class="font-medium">Two-Factor Authentication</p>
                            <p class="text-sm text-gray-500">
                                {{ twoFactorEnabled ? 'Enabled' : 'Disabled' }}
                            </p>
                        </div>
                        <Switch v-model="twoFactorEnabled" />
                    </div>
                </CardContent>
            </Card>

            <!-- Setup Instructions -->
            <Card v-if="!twoFactorEnabled">
                <CardHeader>
                    <CardTitle class="flex items-center space-x-2">
                        <Smartphone class="h-5 w-5" />
                        <span>Setup Instructions</span>
                    </CardTitle>
                    <CardDescription>
                        Follow these steps to enable two-factor authentication.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-start space-x-3">
                            <div
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-xs font-medium text-blue-600"
                            >
                                1
                            </div>
                            <div>
                                <p class="font-medium">
                                    Download an authenticator app
                                </p>
                                <p class="text-sm text-gray-500">
                                    Install Google Authenticator, Authy, or
                                    similar app on your phone.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3">
                            <div
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-xs font-medium text-blue-600"
                            >
                                2
                            </div>
                            <div>
                                <p class="font-medium">Scan the QR code</p>
                                <p class="text-sm text-gray-500">
                                    Use your authenticator app to scan the QR
                                    code that will be displayed.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3">
                            <div
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-xs font-medium text-blue-600"
                            >
                                3
                            </div>
                            <div>
                                <p class="font-medium">
                                    Enter verification code
                                </p>
                                <p class="text-sm text-gray-500">
                                    Enter the 6-digit code from your
                                    authenticator app to complete setup.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4">
                        <Button>Enable Two-Factor Authentication</Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Recovery Codes -->
            <Card v-if="twoFactorEnabled">
                <CardHeader>
                    <CardTitle class="flex items-center space-x-2">
                        <Key class="h-5 w-5" />
                        <span>Recovery Codes</span>
                    </CardTitle>
                    <CardDescription>
                        Store these recovery codes in a safe place. They can be
                        used to access your account if you lose your phone.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="rounded-md bg-gray-50 p-4">
                        <div class="grid grid-cols-2 gap-2 font-mono text-sm">
                            <div>1a2b-3c4d-5e6f</div>
                            <div>7g8h-9i0j-1k2l</div>
                            <div>3m4n-5o6p-7q8r</div>
                            <div>9s0t-1u2v-3w4x</div>
                            <div>5y6z-7a8b-9c0d</div>
                            <div>1e2f-3g4h-5i6j</div>
                        </div>
                    </div>

                    <div class="flex space-x-2">
                        <Button variant="outline">Download Codes</Button>
                        <Button variant="outline">Regenerate Codes</Button>
                        <Button variant="destructive">Disable 2FA</Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
