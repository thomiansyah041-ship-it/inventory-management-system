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
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Lock } from 'lucide-vue-next';

defineOptions({
    layout: AppLayout,
});

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.put('/settings/password', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
};

const breadcrumbs = [
    {
        title: 'Settings',
        href: settings(),
    },
    {
        title: 'Password',
        href: '/settings/password',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Password Settings" />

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
                    <Lock class="h-6 w-6 text-gray-600" />
                    <h1 class="text-2xl font-bold text-gray-900">
                        Password Settings
                    </h1>
                </div>
            </div>

            <!-- Password Form -->
            <Card>
                <CardHeader>
                    <CardTitle>Update Password</CardTitle>
                    <CardDescription>
                        Ensure your account is using a long, random password to
                        stay secure.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="space-y-2">
                            <Label for="current_password"
                                >Current Password</Label
                            >
                            <Input
                                id="current_password"
                                v-model="form.current_password"
                                type="password"
                                placeholder="Enter your current password"
                                required
                            />
                            <span
                                v-if="form.errors.current_password"
                                class="text-sm text-red-500"
                            >
                                {{ form.errors.current_password }}
                            </span>
                        </div>

                        <div class="space-y-2">
                            <Label for="password">New Password</Label>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                placeholder="Enter your new password"
                                required
                            />
                            <span
                                v-if="form.errors.password"
                                class="text-sm text-red-500"
                            >
                                {{ form.errors.password }}
                            </span>
                        </div>

                        <div class="space-y-2">
                            <Label for="password_confirmation"
                                >Confirm Password</Label
                            >
                            <Input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                placeholder="Confirm your new password"
                                required
                            />
                            <span
                                v-if="form.errors.password_confirmation"
                                class="text-sm text-red-500"
                            >
                                {{ form.errors.password_confirmation }}
                            </span>
                        </div>

                        <div class="flex justify-end space-x-2">
                            <Button type="button" variant="outline" as-child>
                                <Link :href="settings()">Cancel</Link>
                            </Button>
                            <Button type="submit" :disabled="form.processing">
                                {{
                                    form.processing
                                        ? 'Updating...'
                                        : 'Update Password'
                                }}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
