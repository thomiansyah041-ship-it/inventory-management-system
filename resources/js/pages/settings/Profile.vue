<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { settings } from '@/utils/route';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, User } from 'lucide-vue-next';

defineOptions({
    layout: AppLayout,
});

const page = usePage();
const user = page.props.auth?.user || {};

const form = useForm({
    name: user.name || '',
    email: user.email || '',
    bio: '',
});

const submit = () => {
    form.put('/settings/profile', {
        preserveScroll: true,
        onSuccess: () => {
            // Success handled by backend
        },
    });
};

const breadcrumbs = [
    {
        title: 'Settings',
        href: settings(),
    },
    {
        title: 'Profile',
        href: '/settings/profile',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Profile Settings" />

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
                    <User class="h-6 w-6 text-gray-600" />
                    <h1 class="text-2xl font-bold text-gray-900">
                        Profile Settings
                    </h1>
                </div>
            </div>

            <!-- Profile Form -->
            <Card>
                <CardHeader>
                    <CardTitle>Profile Information</CardTitle>
                    <CardDescription>
                        Update your account's profile information and email
                        address.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="space-y-2">
                                <Label for="name">Name</Label>
                                <Input
                                    id="name"
                                    v-model="form.name"
                                    placeholder="Enter your name"
                                    required
                                />
                                <span
                                    v-if="form.errors.name"
                                    class="text-sm text-red-500"
                                >
                                    {{ form.errors.name }}
                                </span>
                            </div>
                            <div class="space-y-2">
                                <Label for="email">Email</Label>
                                <Input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    placeholder="Enter your email"
                                    required
                                />
                                <span
                                    v-if="form.errors.email"
                                    class="text-sm text-red-500"
                                >
                                    {{ form.errors.email }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <Label for="bio">Bio (Optional)</Label>
                            <textarea
                                id="bio"
                                v-model="form.bio"
                                rows="3"
                                class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                placeholder="Tell us about yourself"
                            ></textarea>
                        </div>

                        <div class="flex justify-end space-x-2">
                            <Button type="button" variant="outline" as-child>
                                <Link :href="settings()">Cancel</Link>
                            </Button>
                            <Button type="submit" :disabled="form.processing">
                                {{
                                    form.processing
                                        ? 'Saving...'
                                        : 'Save Changes'
                                }}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
