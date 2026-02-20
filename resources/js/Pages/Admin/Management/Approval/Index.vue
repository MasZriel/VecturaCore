<script setup>
import { Head, useForm, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { reactive, onMounted } from "vue";

const props = defineProps({
    userPending: Object,
    roles: Array,
});

const selectedRoles = reactive({});

onMounted(() => {
    props.userPending.data.forEach(user => {
        if (!selectedRoles[user.id]) {
            selectedRoles[user.id] = [];
        }
    });
});


function approve(userId) {
    const form = useForm({ roles: selectedRoles[userId] || [] });
    form.put(route("admin.approval.update", userId), {
        preserveState: false,
    });
}

function formatRole(name) {
    return name.replace(/_/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
}
</script>

<template>
    <Head title="Approval" />
    <AppSidebar>
        <div class="p-8 max-w-7xl mx-auto">
            <h1 class="text-2xl font-semibold mb-4">User Approval</h1>

            <div v-if="$page.props.flash.success" class="mb-4 text-green-600 font-medium">
                {{ $page.props.flash.success }}
            </div>

            <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Username</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Full Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="user in userPending.data" :key="user.id">
                            <td class="px-6 py-4">{{ user.username }}</td>
                            <td class="px-6 py-4">{{ user.full_name }}</td>
                            <td class="px-6 py-4">{{ user.email }}</td>
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                    :class="user.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'"
                                >
                                    {{ user.status }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="user.status === 'pending'" class="space-y-3">
                                    <div class="flex flex-wrap gap-4">
                                        <label v-for="role in roles" :key="role.id" class="inline-flex items-center">
                                            <input
                                                type="checkbox"
                                                v-model="selectedRoles[user.id]"
                                                :value="role.id"
                                                class="rounded border-gray-300 text-blue-600 shadow-sm"
                                            />
                                            <span class="ml-2 text-sm">{{ formatRole(role.role_name) }}</span>
                                        </label>
                                    </div>

                                    <button
                                        @click="approve(user.id)"
                                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
                                    >
                                        Approve
                                    </button>
                                </div>

                                <div v-else>
                                    <span class="text-green-600 font-semibold">Approved</span>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="userPending.data.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                No pending users found
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex items-center justify-between">
                    <div class="text-sm text-gray-700">
                        Showing {{ userPending.from ?? 0 }} to {{ userPending.to ?? 0 }} of {{ userPending.total }} results
                    </div>
                    <div class="flex space-x-1">
                        <Link
                            v-for="link in userPending.links"
                            :key="link.label"
                            :href="link.url ?? '#'"
                            v-html="link.label"
                            class="px-3 py-1 border rounded text-sm"
                            :class="{
                                'bg-blue-600 text-white border-blue-600': link.active,
                                'text-gray-500 pointer-events-none opacity-50': !link.url,
                                'hover:bg-gray-100': link.url && !link.active,
                            }"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
