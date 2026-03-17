<script setup>
import { Head, Link, router, usePage, useForm } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import Modal from "@/Components/Modal.vue";
import InputLabel from "@/Components/InputLabel.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import { ref, computed, onMounted, onUnmounted } from "vue";

const props = defineProps({
    logs: Object,
});

onMounted(() => {
    if (window.Echo) {
        window.Echo.private('approvals')
            .listen('.ActivityLogCreated', (e) => {
                router.reload({ only: ['logs'] });
            })
            .listen('.ActivityLogUpdated', (e) => {
                router.reload({ only: ['logs'] });
            });
    }
});

onUnmounted(() => {
    if (window.Echo) {
        window.Echo.leaveChannel('approvals');
    }
});

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("en-US", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

const formatDuration = (hours) => {
    if (!hours) return "00:00:00";
    const totalSeconds = Math.round(hours * 3600);
    const h = String(Math.floor(totalSeconds / 3600)).padStart(2, "0");
    const m = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, "0");
    const s = String(totalSeconds % 60).padStart(2, "0");
    return `${h}:${m}:${s}`;
};

const page = usePage();
const user = computed(() => page.props.auth.user);
const isPM = computed(() => user.value.role === 'manager' || page.url.includes('/manager/'));
const isAuditor = computed(() => user.value.role === 'auditor' || page.url.includes('/auditor/'));

const getStatusBadge = (status) => {
    const statusMap = {
        pending: "bg-amber-100 text-amber-700",
        submitted: "bg-sky-100 text-sky-700",
        approved: "bg-emerald-100 text-emerald-700",
        rejected: "bg-rose-100 text-rose-700",
    };
    return statusMap[status] || "bg-slate-100 text-slate-700";
};

// Logika Approval Berjenjang
const approveLog = (logId) => {
    const levelText = isPM.value ? "(Level 1: PM Approval)" : "(Level 2: Auditor Final Approval)";
    if (confirm(`Approve this activity log? ${levelText}`)) {
        router.post(route('activityApproval.update', { role: page.url.split('/')[1], activityLog: logId }), {
            status: 'approved'
        });
    }
};

const showRejectModal = ref(false);
const selectedLog = ref(null);

const formReject = useForm({
    status: 'rejected',
    rejection_note: '',
});

const openRejectModal = (log) => {
    selectedLog.value = log;
    formReject.rejection_note = '';
    showRejectModal.value = true;
};

const closeRejectModal = () => {
    showRejectModal.value = false;
    selectedLog.value = null;
    formReject.reset();
};

const submitReject = () => {
    formReject.post(route('activityApproval.update', {
        role: page.url.split('/')[1],
        activityLog: selectedLog.value.id
    }), {
        onSuccess: () => closeRejectModal(),
    });
};
</script>

<template>
    <Head title="Activity Approval" />
    <AppSidebar>
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-slate-900">
                    Activity Approval {{ isPM ? '(Level 1: PM)' : (isAuditor ? '(Level 2: Auditor)' : '(Admin View)') }}
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ isPM ? 'Review and approve daily activity logs submitted by staff.' : 'Final review and approve activity logs that have been checked by PM.' }}
                </p>
            </div>

            <div class="bg-white shadow overflow-hidden sm:rounded-2xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Staff</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Project / Task</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Duration</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-center text-xs font-bold text-slate-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        <tr v-for="log in logs?.data" :key="log.id" class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700">
                                {{ formatDate(log.activity_date) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-700 text-xs font-bold overflow-hidden">
                                        <img
                                            v-if="log.user?.image && log.user?.image !== 'user.png'"
                                            :src="log.user.image.startsWith('http') ? log.user.image : '/storage/' + log.user.image"
                                            :alt="log.user.full_name"
                                            class="h-full w-full object-cover"
                                        />
                                        <template v-else>
                                            {{ log.user.full_name.charAt(0) }}
                                        </template>
                                    </div>
                                    <span class="text-sm font-medium text-slate-900">{{ log.user.full_name }}</span>
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-slate-900">{{ log.task.project?.project_name }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ log.task.task_name }}</p>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900 font-medium">
                                {{ formatDuration(log.duration_hours) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="['px-2.5 py-1 rounded-lg text-[11px] font-bold uppercase tracking-wider', getStatusBadge(log.status)]">
                                    {{ log.status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link
                                        v-if="log.status !== 'pending'"
                                        :href="route('revision.index', { role: page.url.split('/')[1], activityLog: log.id })"
                                        class="inline-flex items-center px-4 py-2 border border-slate-200 text-sm font-bold rounded-xl text-slate-600 bg-slate-50 hover:bg-slate-100 transition-all"
                                    >
                                        History
                                    </Link>

                                    <div class="flex items-center gap-2" v-if="log.status === 'pending' || log.status === 'submitted'">
                                        <button
                                            @click="openRejectModal(log)"
                                            class="inline-flex items-center px-4 py-2 border border-rose-200 text-sm font-bold rounded-xl text-rose-600 bg-rose-50 hover:bg-rose-100 transition-all"
                                        >
                                            Reject
                                        </button>

                                        <button
                                            @click="approveLog(log.id)"
                                            :class="[
                                                'inline-flex items-center px-4 py-2 border border-transparent text-sm font-bold rounded-xl text-white shadow-sm transition-all',
                                                isPM && log.status === 'pending' ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-emerald-600 hover:bg-emerald-700'
                                            ]"
                                        >
                                            {{ isPM && log.status === 'pending' ? 'Verify & Forward' : 'Final Approve' }}
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!logs?.data?.length">
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 italic">
                                No activity logs pending for approval.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rejection Modal -->
        <Modal :show="showRejectModal" @close="closeRejectModal">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900">
                    Reject Activity Log
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Provide a revision note to help the team understand what needs to be fixed.
                    {{ isAuditor ? 'This log will be returned to the Project Manager.' : 'This task will be returned to the Staff (In Progress).' }}
                </p>

                <div class="mt-6">
                    <InputLabel for="rejection_note" value="Revision Note" class="sr-only" />
                    <textarea
                        id="rejection_note"
                        v-model="formReject.rejection_note"
                        class="mt-1 block w-full border-slate-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                        rows="4"
                        placeholder="e.g., Please fix the documentation part..."
                    ></textarea>
                    <InputError :message="formReject.errors.rejection_note" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="closeRejectModal">Cancel</SecondaryButton>
                    <PrimaryButton
                        class="bg-rose-600 hover:bg-rose-700"
                        :class="{ 'opacity-25': formReject.processing }"
                        :disabled="formReject.processing"
                        @click="submitReject"
                    >
                        Confirm Rejection
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    </AppSidebar>
</template>
