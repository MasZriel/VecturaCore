<script setup>
import { Head, useForm, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";

const props = defineProps({
    roles: Array,
});


const form = useForm({
    username: "",
    full_name: "",
    email: "",
    password: "",
    password_confirmation: "",
    roles: [],
});

function submit() {
    form.post(route("admin.users.store"));
}
</script>

<template>
    <Head title="Create User" />
    <AppSidebar>
        <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="text-2xl font-light text-gray-900 tracking-tight">Create New User</h1>
                <p class="text-sm text-gray-500 mt-1">Add a new user to the system with appropriate roles</p>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                <form @submit.prevent="submit" class="divide-y divide-gray-200">
                    <div class="p-6 space-y-6">
                        <h2 class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Account Information</h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="relative">
                                <input
                                    id="username"
                                    type="text"
                                    v-model="form.username"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    :class="{ 'border-red-500': form.errors.username }"
                                    placeholder=" "
                                />
                                <label
                                    for="username"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{ 'text-red-500': form.errors.username }"
                                >
                                    Username
                                </label>
                                <p v-if="form.errors.username" class="mt-1 text-xs text-red-500">{{ form.errors.username }}</p>
                            </div>

                            <div class="relative">
                                <input
                                    id="full_name"
                                    type="text"
                                    v-model="form.full_name"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    :class="{ 'border-red-500': form.errors.full_name }"
                                    placeholder=" "
                                />
                                <label
                                    for="full_name"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{ 'text-red-500': form.errors.full_name }"
                                >
                                    Full Name
                                </label>
                                <p v-if="form.errors.full_name" class="mt-1 text-xs text-red-500">{{ form.errors.full_name }}</p>
                            </div>
                        </div>

                        <div class="relative">
                            <input
                                id="email"
                                type="email"
                                v-model="form.email"
                                class="peer lowercase w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                :class="{ 'border-red-500': form.errors.email }"
                                placeholder=" "
                            />
                            <label
                                for="email"
                                class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                :class="{ 'text-red-500': form.errors.email }"
                            >
                                Email Address
                            </label>
                            <p v-if="form.errors.email" class="mt-1 text-xs text-red-500">{{ form.errors.email }}</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-6">
                        <h2 class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Security</h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="relative">
                                <input
                                    id="password"
                                    type="password"
                                    v-model="form.password"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    :class="{ 'border-red-500': form.errors.password }"
                                    placeholder=" "
                                />
                                <label
                                    for="password"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{ 'text-red-500': form.errors.password }"
                                >
                                    Password
                                </label>
                                <p v-if="form.errors.password" class="mt-1 text-xs text-red-500">{{ form.errors.password }}</p>
                            </div>

                            <div class="relative">
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    v-model="form.password_confirmation"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    placeholder=" "
                                />
                                <label
                                    for="password_confirmation"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                >
                                    Confirm Password
                                </label>
                            </div>
                        </div>

                        <p class="text-xs text-gray-400 mt-1">Minimum 8 characters with at least one number and one letter</p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Role Assignment</h2>
                            <span class="text-xs text-gray-400">Select one or more roles</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <label
                                v-for="role in roles"
                                :key="role.id"
                                class="relative flex items-center p-4 border rounded-lg cursor-pointer transition-all"
                                :class="[
                                    form.roles.includes(role.id)
                                        ? 'border-gray-600 bg-gray-50'
                                        : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'
                                ]"
                            >
                                <input
                                    type="checkbox"
                                    :value="role.id"
                                    v-model="form.roles"
                                    class="h-4 w-4 text-gray-600 border-gray-300 rounded focus:ring-0 focus:ring-offset-0"
                                />
                                <span class="ml-3 block text-sm font-medium text-gray-700 capitalize">
                                    {{ role.role_name.replace(/_/g, " ") }}
                                </span>

                                <span
                                    v-if="form.roles.includes(role.id)"
                                    class="absolute top-1 right-1 w-2 h-2 bg-gray-600 rounded-full"
                                ></span>
                            </label>
                        </div>

                        <p v-if="form.errors.roles" class="text-xs text-red-500">{{ form.errors.roles }}</p>
                    </div>

                    <div class="px-6 py-4 bg-gray-50 flex items-center justify-between">
                        <Link
                            :href="route('admin.users.index')"
                            class="text-sm text-gray-600 hover:text-gray-900 transition-colors font-medium"
                        >
                            Cancel
                        </Link>

                        <div class="flex items-center space-x-3">
                            <button
                                type="button"
                                @click="form.reset()"
                                class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900 transition-colors font-medium"
                                v-if="form.isDirty"
                            >
                                Reset
                            </button>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-6 py-2.5 bg-gray-900 text-white text-sm font-medium hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-all rounded-lg"
                            >
                                <span v-if="form.processing" class="flex items-center">
                                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Creating...
                                </span>
                                <span v-else>Create User</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <p class="text-xs text-gray-400 mt-4 text-center">
                All fields are required unless marked optional
            </p>
        </div>
    </AppSidebar>
</template>

<style scoped>
.peer:placeholder-shown ~ label {
    font-size: 0.875rem;
    top: 0.75rem;
    transform: translateY(0) scale(1);
    background-color: transparent;
    padding-left: 0.5rem;
    padding-right: 0.5rem;
    z-index: 5;
}

.peer:focus ~ label,
.peer:not(:placeholder-shown) ~ label {
    top: 0rem;
    transform: translateY(-50%) scale(0.85);
    background-color: white;
    padding-left: 0.5rem;
    padding-right: 0.5rem;
    font-size: 0.875rem;
    z-index: 10;
}

.peer:focus ~ label {
    color: #4b5563;
}

input:focus,
select:focus,
textarea:focus {
    outline: none;
    border-color: #4b5563;
    box-shadow: 0 0 0 1px #4b5563;
}

input, label {
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

input[type="checkbox"] {
    accent-color: #4b5563;
}

*:not(input):not(label) {
    transition: none;
}
</style>
