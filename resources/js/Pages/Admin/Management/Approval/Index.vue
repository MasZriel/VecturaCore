<script setup>
import { Head, useForm, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { reactive, onMounted, ref } from "vue";

const showModal = ref(false);
const modalAction = ref(null);
const selectedUserId = ref(null);
const alertError = ref(null);
const showFlashSuccess = ref(true);
const showFlashError = ref(true);

const props = defineProps({
    userPending: Object,
    roles: Array,
});

const selectedRoles = reactive({});

onMounted(() => {
    props.userPending.data.forEach((user) => {
        selectedRoles[user.id] = [];
    });

    if (props.userPending) {
        setTimeout(() => {
            showFlashSuccess.value = false;
        }, 5000);

        setTimeout(() => {
            showFlashError.value = false;
        }, 5000);
    }
});

function openModal(action, userId) {
    modalAction.value = action;
    selectedUserId.value = userId;
    alertError.value = null;
    showModal.value = true;
}

function confirmAction() {
    if (modalAction.value === "approve") {
        const roles = selectedRoles[selectedUserId.value] ?? [];

        if (roles.length === 0) {
            alertError.value = "Please select at least one role";

            setTimeout(() => {
                alertError.value = null;
            }, 5000);
            return;
        }
    }
    alertError.value = null;

    if (modalAction.value === "approve") {
        approve(selectedUserId.value);
    } else if (modalAction.value === "reject") {
        reject(selectedUserId.value);
    }

    showModal.value = false;
}

function approve(userId) {
    const form = useForm({ roles: selectedRoles[userId] ?? [] });
    form.put(route("admin.approval.update", userId), { preserveState: false });
}

function reject(userId) {
    const form = useForm({});
    form.post(route("admin.approval.reject", userId), { preserveState: false });
}

function formatRole(name) {
    return name.replace(/_/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
}
</script>

<template>
    <Head title="Approval" />
    <AppSidebar>
        <div class="p-6 lg:p-8 max-w-7xl mx-auto ">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">User Approval</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Manage and review user registration requests
                </p>
            </div>

            <Transition
                leave-active-class="transition duration-300 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="$page.props.flash.success && showFlashSuccess"
                    class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl"
                >
                    <div class="flex items-center gap-3">
                        <svg
                            class="w-5 h-5 text-green-600"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                        <span class="text-green-700 font-medium">{{
                            $page.props.flash.success
                        }}</span>
                    </div>
                </div>
            </Transition>

            <div
                v-if="$page.props.flash.error"
                class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl"
            >
                <div class="flex items-center gap-3">
                    <svg
                        class="w-5 h-5 text-red-600"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                    <span class="text-red-700 font-medium">{{
                        $page.props.flash.error
                    }}</span>
                </div>
            </div>

            <div
                class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr class="bg-gray-50">
                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider"
                                >
                                    Username
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider"
                                >
                                    Full Name
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider"
                                >
                                    Email
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider"
                                >
                                    Status
                                </th>
                                <th
                                    class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr
                                v-for="user in userPending.data"
                                :key="user.id"
                                class="hover:bg-gray-50 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <span
                                        class="text-sm font-medium text-gray-900"
                                        >@{{ user.username }}</span
                                    >
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{
                                        user.full_name
                                    }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-600">{{
                                        user.email
                                    }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium border"
                                        :class="{
                                            'bg-yellow-50 text-yellow-700 border-yellow-200':
                                                user.status === 'pending',
                                            'bg-green-50 text-green-700 border-green-200':
                                                user.status === 'active',
                                            'bg-red-50 text-red-700 border-red-200':
                                                user.status === 'rejected',
                                            'bg-gray-50 text-gray-700 border-gray-200':
                                                user.status === 'suspended',
                                        }"
                                    >
                                        <span
                                            class="w-1.5 h-1.5 rounded-full mr-1.5"
                                            :class="{
                                                'bg-yellow-500':
                                                    user.status === 'pending',
                                                'bg-green-500':
                                                    user.status === 'active',
                                                'bg-red-500':
                                                    user.status === 'rejected',
                                                'bg-gray-500':
                                                    user.status === 'suspended',
                                            }"
                                        ></span>
                                        {{
                                            user.status
                                                .charAt(0)
                                                .toUpperCase() +
                                            user.status.slice(1)
                                        }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div
                                        v-if="user.status === 'pending'"
                                        class="space-y-4"
                                    >
                                        <div class="grid grid-cols-1 gap-2">
                                            <label
                                                v-for="role in roles"
                                                :key="role.id"
                                                class="relative flex items-center p-2 rounded-lg border cursor-pointer transition-all"
                                                :class="
                                                    selectedRoles[
                                                        user.id
                                                    ]?.includes(role.id)
                                                        ? 'border-blue-500 bg-blue-50'
                                                        : 'border-gray-200 hover:border-gray-300 bg-white'
                                                "
                                            >
                                                <input
                                                    type="checkbox"
                                                    v-model="
                                                        selectedRoles[user.id]
                                                    "
                                                    :value="role.id"
                                                    class="w-4 h-4 fle text-blue-600 border-gray-300 rounded focus:ring-blue-500 focus:ring-offset-0"
                                                />
                                                <span
                                                    class="ml-2 text-sm font-medium text-gray-700"
                                                >
                                                    {{
                                                        formatRole(
                                                            role.role_name,
                                                        )
                                                    }}
                                                </span>
                                            </label>
                                        </div>

                                        <div
                                            class="flex justify-center items-center gap-2"
                                        >
                                            <button
                                                @click="
                                                    openModal(
                                                        'approve',
                                                        user.id,
                                                    )
                                                "
                                                class="inline-flex items-center justify-center w-full py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm"
                                            >
                                                <svg
                                                    class="w-4 h-4 mr-2"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M5 13l4 4L19 7"
                                                    />
                                                </svg>
                                                Approve
                                            </button>
                                            <button
                                                @click="
                                                    openModal('reject', user.id)
                                                "
                                                class="inline-flex items-center justify-center w-full py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg transition-colors shadow-sm"
                                            >
                                                <svg
                                                    class="w-4 h-4 mr-2"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M6 18L18 6M6 6l12 12"
                                                    />
                                                </svg>
                                                Reject
                                            </button>
                                        </div>
                                    </div>

                                    <div v-else>
                                        <span
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium border"
                                            :class="{
                                                'bg-green-50 text-green-700 border-green-200':
                                                    user.status === 'active',
                                                'bg-red-50 text-red-700 border-red-200':
                                                    user.status === 'rejected',
                                                'bg-gray-50 text-gray-700 border-gray-200':
                                                    user.status === 'suspended',
                                            }"
                                        >
                                            <svg
                                                v-if="user.status === 'active'"
                                                class="w-4 h-4 mr-1.5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                                />
                                            </svg>
                                            <svg
                                                v-else-if="
                                                    user.status === 'rejected'
                                                "
                                                class="w-4 h-4 mr-1.5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M6 18L18 6M6 6l12 12"
                                                />
                                            </svg>
                                            <svg
                                                v-else
                                                class="w-4 h-4 mr-1.5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"
                                                />
                                            </svg>
                                            {{
                                                user.status
                                                    .charAt(0)
                                                    .toUpperCase() +
                                                user.status.slice(1)
                                            }}
                                        </span>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="userPending.data.length === 0">
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div
                                        class="flex flex-col items-center justify-center"
                                    >
                                        <svg
                                            class="w-16 h-16 text-gray-300 mb-4"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.5"
                                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                            />
                                        </svg>
                                        <h3
                                            class="text-lg font-medium text-gray-900"
                                        >
                                            No pending users register
                                        </h3>
                                        <p class="mt-1 text-sm text-gray-500">
                                            All user registration requests have
                                            been processed.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <Teleport to="body">
                        <div
                            v-if="showModal"
                            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
                        >
                            <div
                                class="bg-white rounded-xl p-6 max-w-md w-full shadow-xl"
                            >
                                <h3 class="text-lg font-bold text-gray-900">
                                    {{
                                        modalAction === "approve"
                                            ? "Approve"
                                            : "Reject"
                                    }}
                                </h3>
                                <p class="mt-2 text-sm text-gray-600">
                                    Are you sure you want to
                                    {{ modalAction }} this user?
                                </p>

                                <Transition
                                    enter-active-class="transition duration-300 ease-out"
                                    enter-from-class="opacity-0 -translate-y-2"
                                    enter-to-class="opacity-100 translate-y-0"
                                    leave-active-class="transition duration-300 ease-in"
                                    leave-from-class="opacity-100 translate-y-0"
                                    leave-to-class="opacity-0 -translate-y-2"
                                >
                                    <div
                                        v-if="alertError"
                                        class="mt-4 p-3 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2"
                                    >
                                        <svg
                                            class="w-5 h-5 text-red-500 shrink-0"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                            />
                                        </svg>
                                        <span class="text-sm text-red-700">{{
                                            alertError
                                        }}</span>
                                    </div>
                                </Transition>
                                <div class="mt-6 flex justify-end gap-2">
                                    <button
                                        @click="showModal = false"
                                        class="px-4 py-2 border border-gray-300 rounded-lg text-sm"
                                    >
                                        Cancel
                                    </button>
                                    <button
                                        @click="confirmAction"
                                        class="px-4 py-2 rounded-lg text-sm text-white"
                                        :class="
                                            modalAction === 'approve'
                                                ? 'bg-blue-600'
                                                : 'bg-red-600'
                                        "
                                    >
                                        Confirm
                                    </button>
                                </div>
                            </div>
                        </div>
                    </Teleport>
                </div>

                <div
                    class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex flex-col sm:flex-row items-center justify-between gap-4"
                >
                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">{{
                            userPending.from ?? 0
                        }}</span>
                        to
                        <span class="font-medium">{{
                            userPending.to ?? 0
                        }}</span>
                        of
                        <span class="font-medium">{{ userPending.total }}</span>
                        results
                    </div>

                    <div class="flex items-center gap-2">
                        <Link
                            v-for="link in userPending.links"
                            :key="link.label"
                            :href="link.url ?? '#'"
                            v-html="link.label"
                            class="px-3 py-1.5 text-sm font-medium rounded-lg border transition-all"
                            :class="{
                                'bg-blue-600 text-white border-blue-600 hover:bg-blue-700':
                                    link.active,
                                'text-gray-400 border-gray-200 cursor-not-allowed bg-gray-50':
                                    !link.url,
                                'text-gray-700 border-gray-300 hover:bg-gray-50 hover:border-gray-400':
                                    link.url && !link.active,
                            }"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
