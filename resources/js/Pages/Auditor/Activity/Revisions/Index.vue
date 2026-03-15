<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppSidebar from '@/Components/AppSidebar.vue';

// Import Swiper components and modules
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Pagination, Navigation, Autoplay, Grid, Keyboard } from 'swiper/modules';

// Import Swiper styles
import 'swiper/css';
import 'swiper/css/grid';
import 'swiper/css/pagination';
import 'swiper/css/navigation';

const props = defineProps({
    revisions: Array,
});

const page = usePage();

// Helper: Format Tanggal & Waktu (Bahasa Indonesia)
const formatDateTime = (date) => {
    return new Date(date).toLocaleString('us-US', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Helper: Warna berdasarkan aksi
const getActionClasses = (action) => {
    switch (action) {
        case 'approved': return 'bg-emerald-100 text-emerald-700 border-emerald-200';
        case 'rejected': return 'bg-rose-100 text-rose-700 border-rose-200';
        case 'submitted': return 'bg-blue-100 text-blue-700 border-blue-200';
        default: return 'bg-slate-100 text-slate-700 border-slate-200';
    }
};

// Swiper Modules
const modules = [Pagination, Navigation, Autoplay, Grid, Keyboard];
</script>

<template>
    <Head title="Revision History" />

    <AppSidebar>
        <div class="py-8 bg-slate-50 min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <!-- Header Section -->
                <div class="mb-8 flex justify-between items-end">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">Activity Revision History</h1>
                        <p class="text-sm text-slate-500 mt-1">Audit trail grid slider of all modifications and approvals.</p>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="revisions.length === 0" class="bg-white p-16 rounded-3xl shadow-sm border border-slate-200 text-center">
                    <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-10 h-10 text-slate-400">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800">No History Records</h3>
                    <p class="text-slate-500 mt-2">There are no revision logs recorded in the system yet.</p>
                </div>

                <!-- Swiper Grid Slider Layout -->
                <div v-else class="swiper-container pb-16">
                    <swiper
                        :modules="modules"
                        :slides-per-view="1"
                        :slides-per-group="1"
                        :grid="{ rows: 2, fill: 'row' }"
                        :space-between="20"
                        :keyboard="{ enabled: true, onlyInViewport: false }"
                        :pagination="{
                            el: '.custom-swiper-pagination',
                            clickable: true,
                            type: 'bullets'
                        }"
                        :breakpoints="{
                            640: {
                                slidesPerView: 2,
                                slidesPerGroup: 2,
                                grid: { rows: 2, fill: 'row' },
                                spaceBetween: 20
                            },
                            1024: {
                                slidesPerView: 3,
                                slidesPerGroup: 3,
                                grid: { rows: 2, fill: 'row' },
                                spaceBetween: 24
                            }
                        }"
                        class="revision-swiper"
                    >
                        <swiper-slide v-for="rev in revisions" :key="rev.id" class="h-auto">
                            <div class="group bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-all duration-300 flex flex-col h-full overflow-hidden mb-2">

                                <!-- Top Header: Role & Action -->
                                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                                    <div class="flex items-center gap-2">
                                        <div class="w-1.5 h-1.5 rounded-full bg-indigo-500"></div>
                                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">{{ rev.role?.role_name || 'N/A' }}</span>
                                    </div>
                                    <span :class="['px-2.5 py-1 rounded-lg text-[9px] font-bold uppercase tracking-wider border shadow-sm', getActionClasses(rev.action)]">
                                        {{ rev.action }}
                                    </span>
                                </div>

                                <!-- Content Area -->
                                <div class="p-5 flex-grow">
                                    <!-- User Info -->
                                    <div class="flex items-center gap-3 mb-4">
                                        <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700 font-bold text-sm border border-slate-200 shadow-sm">
                                            {{ rev.user?.full_name?.charAt(0) || '?' }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900 leading-none mb-1">{{ rev.user?.full_name || 'Unknown User' }}</p>
                                            <p class="text-[11px] text-slate-400 font-medium">{{ formatDateTime(rev.created_at) }}</p>
                                        </div>
                                    </div>

                                    <!-- Project & Task -->
                                    <div class="bg-slate-50 rounded-xl p-3.5 mb-4 border border-slate-100">
                                        <div class="flex items-start gap-2.5">
                                            <div class="p-1.5 bg-white rounded-lg border border-slate-200 shadow-sm shrink-0">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-indigo-500">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.625-1.219c.837.141 1.582.5 2.141 1.022M16.5 13.5v.008h-.008V13.5h.008Zm0 2.25v.008h-.008V15.75h.008Zm-2.25-4.5h.008v.008H14.25V11.25Zm0 2.25h.008v.008H14.25V13.5Zm0 2.25h.008v.008H14.25V15.75Zm-2.25-4.5h.008v.008H12V11.25Zm0 2.25h.008v.008H12V13.5Zm0 2.25h.008v.008H12V15.75Zm-2.25-4.5h.008v.008H9.75V11.25Zm0 2.25h.008v.008H9.75V13.5Zm0 2.25h.008v.008H9.75V15.75Zm-2.25-4.5h.008v.008H7.5V11.25Zm0 2.25h.008v.008H7.5V13.5Zm0 2.25h.008v.008H7.5V15.75Zm-.75-6.75h13.5a2.25 2.25 0 0 1 2.25 2.25v.75H2.25v-.75a2.25 2.25 0 0 1 2.25-2.25Z" />
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-xs font-bold text-slate-900 uppercase leading-none mb-1.5 line-clamp-1">{{ rev.activity_log?.task?.project?.project_name || 'N/A' }}</p>
                                                <p class="text-[11px] text-slate-500 font-medium line-clamp-1 leading-relaxed">{{ rev.activity_log?.task?.task_name || 'N/A' }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Comment -->
                                    <div class="mb-4">
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 px-1">Revision Note</p>
                                        <div class="bg-white rounded-xl p-3.5 border border-slate-100 shadow-sm min-h-[60px] italic">
                                            <p class="text-[11px] text-slate-600 leading-relaxed line-clamp-3">
                                                "{{ rev.comment || 'No specific comment provided.' }}"
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Snapshot Compare -->
                                    <div v-if="rev.payload_before && rev.payload_after" class="grid grid-cols-2 gap-3 mt-auto">
                                        <div class="bg-rose-50 border border-rose-100 rounded-xl p-2.5">
                                            <span class="text-[8px] font-bold text-rose-500 uppercase block mb-1 tracking-tighter">Previous State</span>
                                            <span class="text-[10px] font-black text-rose-700 uppercase tracking-tight">{{ rev.payload_before.status }}</span>
                                        </div>
                                        <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-2.5">
                                            <span class="text-[8px] font-bold text-emerald-500 uppercase block mb-1 tracking-tighter">Current State</span>
                                            <span class="text-[10px] font-black text-emerald-700 uppercase tracking-tight">{{ rev.payload_after.status }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Footer -->
                                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
                                    <span class="text-[9px] font-bold text-slate-400">REFERENCE: #{{ rev.id.split('-')[0].toUpperCase() }}</span>
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-tighter italic">Secured Audit Log</span>
                                    </div>
                                </div>
                            </div>
                        </swiper-slide>
                    </swiper>

                    <!-- Custom Pagination Dots -->
                    <div class="custom-swiper-pagination"></div>
                </div>

                <!-- Footer Info -->
                <div v-if="revisions.length > 0" class="text-center pb-12">
                    <p class="text-[10px] font-bold text-slate-300 uppercase tracking-[0.2em]">Grid Slider Navigation</p>
                </div>

            </div>
        </div>
    </AppSidebar>
</template>

<style scoped>
.swiper-container {
    position: relative;
    width: 100%;
}
.revision-swiper {
    position: relative;
    overflow: hidden;
    height: auto;
    padding: 0 0 50px;
}
:deep(.revision-swiper .swiper-wrapper) {
    flex-direction: row !important;
}
.swiper-slide {
    height: auto !important;
}

.custom-swiper-pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
    z-index: 10;
}
:deep(.custom-swiper-pagination .swiper-pagination-bullet) {
    width: 10px;
    height: 10px;
    background: #cbd5e1;
    opacity: 0.7;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 0 !important;
    display: inline-block;
}
:deep(.custom-swiper-pagination .swiper-pagination-bullet-active) {
    background: #334155;
    opacity: 1;
    transform: scale(1.2);
    width: 12px;
    height: 12px;
}
:deep(.custom-swiper-pagination .swiper-pagination-bullet:hover) {
    opacity: 1;
    background: #64748b;
}

@media (min-width: 768px) {
    .revision-swiper {
        height: 800px !important;
    }
}
@media (max-width: 767px) {
    .revision-swiper {
        height: auto !important;
    }
}
</style>
