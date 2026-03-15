<script setup>
import { Head, useForm, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { ref } from "vue";


const props = defineProps({
    roles: Array,
    user: Object,
});

const form = useForm({
    username: props.user?.username || "",
    full_name: props.user?.full_name || "",
    email: props.user?.email || "",
    password: "",
    password_confirmation: "",
    roles: props.user?.roles?.map(role => role.id) || [],
});

function submit() {
    form.put(route("admin.users.update", props.user?.id), {});
}

const showPassword = ref(false);
const showConfirmPassword = ref(false);
</script>

<template>
    <Head :title="`Edit User - ${props.user.username}`" />
    <AppSidebar>
        <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="text-2xl font-light text-gray-900 tracking-tight">Edit User</h1>
                <p class="text-sm text-gray-500 mt-1">Update user information and roles</p>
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
                                class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm lowercase"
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
                        <p class="text-xs text-gray-400 -mt-2">Leave password fields empty if you don't want to change it</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="relative">
                                <input
                                    id="password"
                                    :type="showPassword ? 'text' : 'password'"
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
                                    New Password
                                </label>

                                <button
                                    type="button"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors"
                                    @click="showPassword = !showPassword"
                                >
                                    <svg v-if="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M2.42012 12.7132C2.28394 12.4975 2.21584 12.3897 2.17772 12.2234C2.14909 12.0985 2.14909 11.9015 2.17772 11.7766C2.21584 11.6103 2.28394 11.5025 2.42012 11.2868C3.54553 9.50484 6.8954 5 12.0004 5C17.1054 5 20.4553 9.50484 21.5807 11.2868C21.7169 11.5025 21.785 11.6103 21.8231 11.7766C21.8517 11.9015 21.8517 12.0985 21.8231 12.2234C21.785 12.3897 21.7169 12.4975 21.5807 12.7132C20.4553 14.4952 17.1054 19 12.0004 19C6.8954 19 3.54553 14.4952 2.42012 12.7132Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M12.0004 15C13.6573 15 15.0004 13.6569 15.0004 12C15.0004 10.3431 13.6573 9 12.0004 9C10.3435 9 9.0004 10.3431 9.0004 12C9.0004 13.6569 10.3435 15 12.0004 15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M10.7429 5.09232C11.1494 5.03223 11.5686 5 12.0004 5C17.1054 5 20.4553 9.50484 21.5807 11.2868C21.7169 11.5025 21.785 11.6103 21.8231 11.7767C21.8518 11.9016 21.8517 12.0987 21.8231 12.2236C21.7849 12.3899 21.7164 12.4985 21.5792 12.7156C21.2793 13.1901 20.8222 13.8571 20.2165 14.5805M6.72432 6.71504C4.56225 8.1817 3.09445 10.2194 2.42111 11.2853C2.28428 11.5019 2.21587 11.6102 2.17774 11.7765C2.1491 11.9014 2.14909 12.0984 2.17771 12.2234C2.21583 12.3897 2.28393 12.4975 2.42013 12.7132C3.54554 14.4952 6.89541 19 12.0004 19C14.0588 19 15.8319 18.2676 17.2888 17.2766M3.00042 3L21.0004 21M9.8791 9.87868C9.3362 10.4216 9.00042 11.1716 9.00042 12C9.00042 13.6569 10.3436 15 12.0004 15C12.8288 15 13.5788 14.6642 14.1217 14.1213" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>

                                <p v-if="form.errors.password" class="mt-1 text-xs text-red-500">{{ form.errors.password }}</p>
                            </div>

                            <div class="relative">
                                <input
                                    id="password_confirmation"
                                    :type="showConfirmPassword ? 'text' : 'password'"
                                    v-model="form.password_confirmation"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    placeholder=" "
                                />
                                <label
                                    for="password_confirmation"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                >
                                    Confirm New Password
                                </label>

                                <button
                                    type="button"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors"
                                    @click="showConfirmPassword = !showConfirmPassword"
                                >
                                    <svg v-if="!showConfirmPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M2.42012 12.7132C2.28394 12.4975 2.21584 12.3897 2.17772 12.2234C2.14909 12.0985 2.14909 11.9015 2.17772 11.7766C2.21584 11.6103 2.28394 11.5025 2.42012 11.2868C3.54553 9.50484 6.8954 5 12.0004 5C17.1054 5 20.4553 9.50484 21.5807 11.2868C21.7169 11.5025 21.785 11.6103 21.8231 11.7766C21.8517 11.9015 21.8517 12.0985 21.8231 12.2234C21.785 12.3897 21.7169 12.4975 21.5807 12.7132C20.4553 14.4952 17.1054 19 12.0004 19C6.8954 19 3.54553 14.4952 2.42012 12.7132Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M12.0004 15C13.6573 15 15.0004 13.6569 15.0004 12C15.0004 10.3431 13.6573 9 12.0004 9C10.3435 9 9.0004 10.3431 9.0004 12C9.0004 13.6569 10.3435 15 12.0004 15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M10.7429 5.09232C11.1494 5.03223 11.5686 5 12.0004 5C17.1054 5 20.4553 9.50484 21.5807 11.2868C21.7169 11.5025 21.785 11.6103 21.8231 11.7767C21.8518 11.9016 21.8517 12.0987 21.8231 12.2236C21.7849 12.3899 21.7164 12.4985 21.5792 12.7156C21.2793 13.1901 20.8222 13.8571 20.2165 14.5805M6.72432 6.71504C4.56225 8.1817 3.09445 10.2194 2.42111 11.2853C2.28428 11.5019 2.21587 11.6102 2.17774 11.7765C2.1491 11.9014 2.14909 12.0984 2.17771 12.2234C2.21583 12.3897 2.28393 12.4975 2.42013 12.7132C3.54554 14.4952 6.89541 19 12.0004 19C14.0588 19 15.8319 18.2676 17.2888 17.2766M3.00042 3L21.0004 21M9.8791 9.87868C9.3362 10.4216 9.00042 11.1716 9.00042 12C9.00042 13.6569 10.3436 15 12.0004 15C12.8288 15 13.5788 14.6642 14.1217 14.1213" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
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
                                    Updating...
                                </span>
                                <span v-else>Update User</span>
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

input[type="email"] {
    text-transform: lowercase;
}

input[type="checkbox"] {
    accent-color: #4b5563;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>
