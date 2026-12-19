<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { ChevronLeft, ChevronRight, MoreHorizontal } from 'lucide-vue-next';
import { Link } from '@inertiajs/vue3';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginationData {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
    links: PaginationLink[];
}

interface Props {
    data: PaginationData;
    showInfo?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showInfo: true,
});

// Get page numbers to display (simple approach)
const getPageNumbers = () => {
    const current = props.data.current_page;
    const last = props.data.last_page;
    const pages = [];

    // Always show first page
    if (last > 0) {
        pages.push(1);
    }

    // Show pages around current page
    const start = Math.max(2, current - 1);
    const end = Math.min(last - 1, current + 1);

    // Add ellipsis if needed
    if (start > 2) {
        pages.push('...');
    }

    // Add middle pages
    for (let i = start; i <= end; i++) {
        if (i !== 1 && i !== last) {
            pages.push(i);
        }
    }

    // Add ellipsis if needed
    if (end < last - 1) {
        pages.push('...');
    }

    // Always show last page (if different from first)
    if (last > 1) {
        pages.push(last);
    }

    return pages;
};

// Get URL for specific page
const getPageUrl = (page: number) => {
    const link = props.data.links.find(l => l.label === String(page));
    return link?.url || '#';
};

// Get previous page URL
const getPrevUrl = () => {
    return props.data.links[0]?.url || '#';
};

// Get next page URL
const getNextUrl = () => {
    return props.data.links[props.data.links.length - 1]?.url || '#';
};
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <!-- Info Text -->
        <div v-if="showInfo" class="text-sm text-gray-600">
            Showing {{ data.from || 0 }} to {{ data.to || 0 }} of {{ data.total || 0 }} results
        </div>

        <!-- Pagination Controls -->
        <div v-if="data.last_page > 1" class="flex items-center gap-1">
            <!-- Previous Button -->
            <Button
                v-if="data.current_page > 1"
                variant="outline"
                size="sm"
                class="glass hover:bg-blue-50/50"
                as-child
            >
                <Link :href="getPrevUrl()">
                    <ChevronLeft class="h-4 w-4" />
                    <span class="sr-only">Previous</span>
                </Link>
            </Button>
            <Button
                v-else
                variant="outline"
                size="sm"
                disabled
                class="glass opacity-50"
            >
                <ChevronLeft class="h-4 w-4" />
                <span class="sr-only">Previous</span>
            </Button>

            <!-- Page Numbers -->
            <template v-for="(page, index) in getPageNumbers()" :key="index">
                <!-- Ellipsis -->
                <Button
                    v-if="page === '...'"
                    variant="ghost"
                    size="sm"
                    disabled
                    class="cursor-default"
                >
                    <MoreHorizontal class="h-4 w-4" />
                </Button>

                <!-- Page Number -->
                <Button
                    v-else
                    :variant="data.current_page === page ? 'default' : 'outline'"
                    size="sm"
                    :class="[
                        data.current_page === page
                            ? 'bg-blue-600 hover:bg-blue-700 text-white'
                            : 'glass hover:bg-blue-50/50'
                    ]"
                    as-child
                >
                    <Link :href="getPageUrl(page as number)">
                        {{ page }}
                    </Link>
                </Button>
            </template>

            <!-- Next Button -->
            <Button
                v-if="data.current_page < data.last_page"
                variant="outline"
                size="sm"
                class="glass hover:bg-blue-50/50"
                as-child
            >
                <Link :href="getNextUrl()">
                    <ChevronRight class="h-4 w-4" />
                    <span class="sr-only">Next</span>
                </Link>
            </Button>
            <Button
                v-else
                variant="outline"
                size="sm"
                disabled
                class="glass opacity-50"
            >
                <ChevronRight class="h-4 w-4" />
                <span class="sr-only">Next</span>
            </Button>
        </div>
    </div>
</template>
