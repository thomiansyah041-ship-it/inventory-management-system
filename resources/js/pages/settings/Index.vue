<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { settings, settingsPassword, settingsProfile } from '@/utils/route';
import { Head, Link } from '@inertiajs/vue3';
import { Bell, ChevronRight, Lock, Settings, User } from 'lucide-vue-next';

defineOptions({
    layout: AppLayout,
});

const settingsMenu = [
    {
        title: 'Profile',
        description: 'Manage your account information and preferences',
        icon: User,
        href: settingsProfile(),
        color: 'text-blue-600',
        bgColor: 'bg-blue-50',
    },
    {
        title: 'Password',
        description: 'Update your password and security settings',
        icon: Lock,
        href: settingsPassword(),
        color: 'text-green-600',
        bgColor: 'bg-green-50',
    },
];

const breadcrumbs = [
    {
        title: 'Settings',
        href: settings(),
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Settings" />

        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center space-x-2">
                <Settings class="h-6 w-6 text-gray-600" />
                <h1 class="text-2xl font-bold text-gray-900">Settings</h1>
            </div>
            <p class="text-gray-600">
                Manage your account settings and preferences.
            </p>

            <!-- Settings Grid -->
            <div class="grid gap-6 md:grid-cols-2">
                <Card
                    v-for="item in settingsMenu"
                    :key="item.title"
                    class="group cursor-pointer transition-all hover:scale-[1.02] hover:shadow-md"
                >
                    <Link :href="item.href" class="block">
                        <CardHeader class="pb-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div
                                        :class="[
                                            'flex h-10 w-10 items-center justify-center rounded-lg',
                                            item.bgColor,
                                        ]"
                                    >
                                        <component
                                            :is="item.icon"
                                            :class="['h-5 w-5', item.color]"
                                        />
                                    </div>
                                    <div>
                                        <CardTitle
                                            class="text-lg font-semibold text-gray-900"
                                        >
                                            {{ item.title }}
                                        </CardTitle>
                                    </div>
                                </div>
                                <ChevronRight
                                    class="h-5 w-5 text-gray-400 transition-colors group-hover:text-gray-600"
                                />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <CardDescription class="text-gray-600">
                                {{ item.description }}
                            </CardDescription>
                        </CardContent>
                    </Link>
                </Card>
            </div>

            <!-- Quick Actions -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center space-x-2">
                        <Bell class="h-5 w-5" />
                        <span>Quick Actions</span>
                    </CardTitle>
                    <CardDescription>
                        Common settings and actions
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="grid gap-3 md:grid-cols-2">
                        <Button
                            variant="outline"
                            class="justify-start"
                            as-child
                        >
                            <Link :href="settingsProfile()">
                                <User class="mr-2 h-4 w-4" />
                                Edit Profile
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            class="justify-start"
                            as-child
                        >
                            <Link :href="settingsPassword()">
                                <Lock class="mr-2 h-4 w-4" />
                                Change Password
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
