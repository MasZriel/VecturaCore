<script setup>
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed  } from "vue";

const page = usePage();
const permissions = computed(() => page.props?.auth?.permissions ?? {});

const props = defineProps({
    project: Object,
});

const title = computed(() => `Edit - ${props.project?.project_name}`);

const form = useForm({
    project_name: props.project.project_name || "",
    description: props.project.description || "",
    start_date: props.project.start_date || "",
    end_date: props.project.end_date || "",
    status: props.project.status || "",
});


const optionsDisable = (optionValue) =>{
    const option = props.project.status;

    if(option === 'active' && optionValue === 'draft') return true;

    if (option === 'completed' && ['draft', 'active'].includes(optionValue)) return true;
    return false
}

const statusOptions = [
    { value: "draft", label: "Draft" },
    { value: "active", label: "Active" },
    { value: "on_hold", label: "On Hold" },
    { value: "completed", label: "Completed" },
    { value: "archived", label: "Archived" },
];

function submit() {
    form.put(
        route("project.update", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
            project: props.project.id,
        }),
    );
}



</script>

<template>
    <Head :title="title" />
    <AppSidebar>
        <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex items-center gap-3">
                <div>
                    <h1
                        class="text-2xl font-light text-gray-900 tracking-tight"
                    >
                        Edit Project
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Update the details for "{{ project.project_name }}"
                    </p>
                </div>
            </div>


            <div
                class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden"
            >
                <form @submit.prevent="submit" class="divide-y divide-gray-200">
                    <div class="p-6 space-y-6">
                        <h2
                            class="text-xs font-semibold text-gray-400 uppercase tracking-wider"
                        >
                            Project Information
                        </h2>

                        <div class="space-y-6">
                            <div class="relative">
                                <input
                                    id="project_name"
                                    type="text"
                                    v-model="form.project_name"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    :class="{
                                        'border-red-500':
                                            form.errors.project_name,
                                    }"
                                    placeholder=" "
                                />
                                <label
                                    for="project_name"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{
                                        'text-red-500':
                                            form.errors.project_name,
                                    }"
                                >
                                    Project Name
                                    <span class="text-red-500">*</span>
                                </label>
                                <p
                                    v-if="form.errors.project_name"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.project_name }}
                                </p>
                            </div>

                            <div class="relative">
                                <textarea
                                    id="description"
                                    v-model="form.description"
                                    rows="4"
                                    class="peer w-full px-4 py-3 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm resize-none"
                                    :class="{
                                        'border-red-500':
                                            form.errors.description,
                                    }"
                                    placeholder=" "
                                ></textarea>
                                <label
                                    for="description"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{
                                        'text-red-500': form.errors.description,
                                    }"
                                >
                                    Description
                                </label>
                                <p
                                    v-if="form.errors.description"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.description }}
                                </p>
                            </div>

                            <div class="relative">
                                <select
                                    id="status"
                                    v-model="form.status"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm appearance-none"
                                    :class="{
                                        'border-red-500': form.errors.status,
                                    }"
                                >
                                    <option value="" disabled></option>
                                    <option
                                        v-for="status in statusOptions"
                                        :key="status.value"
                                        :disabled="optionsDisable(status.value)"
                                        :value="status.value"
                                    >
                                        {{ status.label }}
                                    </option>
                                </select>
                                <label
                                    for="status"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{
                                        'text-red-500': form.errors.status,
                                    }"
                                >
                                    Status <span class="text-red-500">*</span>
                                </label>
                                <svg
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 9l-7 7-7-7"
                                    />
                                </svg>
                                <p
                                    v-if="form.errors.status"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.status }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="relative">
                                    <input
                                        id="start_date"
                                        type="date"
                                        v-model="form.start_date"
                                        class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                        :class="{
                                            'border-red-500':
                                                form.errors.start_date,
                                        }"
                                        placeholder=" "
                                    />
                                    <label
                                        for="start_date"
                                        class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                        :class="{
                                            'text-red-500':
                                                form.errors.start_date,
                                        }"
                                    >
                                        Start Date
                                    </label>
                                    <p
                                        v-if="form.errors.start_date"
                                        class="mt-1 text-xs text-red-500"
                                    >
                                        {{ form.errors.start_date }}
                                    </p>
                                </div>

                                <div class="relative">
                                    <input
                                        id="end_date"
                                        type="date"
                                        v-model="form.end_date"
                                        class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                        :class="{
                                            'border-red-500':
                                                form.errors.end_date,
                                        }"
                                        placeholder=" "
                                    />
                                    <label
                                        for="end_date"
                                        class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                        :class="{
                                            'text-red-500':
                                                form.errors.end_date,
                                        }"
                                    >
                                        End Date
                                    </label>
                                    <p
                                        v-if="form.errors.end_date"
                                        class="mt-1 text-xs text-red-500"
                                    >
                                        {{ form.errors.end_date }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="px-6 py-4 bg-gray-50 flex items-center justify-between"
                    >
                        <Link
                            :href="
                                route('project.index', {
                                    role: permissions.can_manage_users
                                        ? 'admin'
                                        : 'manager',
                                })
                            "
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
                                <span
                                    v-if="form.processing"
                                    class="flex items-center"
                                >
                                    <svg
                                        class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle
                                            class="opacity-25"
                                            cx="12"
                                            cy="12"
                                            r="10"
                                            stroke="currentColor"
                                            stroke-width="4"
                                        ></circle>
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        ></path>
                                    </svg>
                                    Saving...
                                </span>
                                <span v-else>Save Changes</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <p class="text-xs text-gray-400 mt-4 text-center">
                Fields marked with <span class="text-red-500">*</span> are
                required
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

input,
label,
select,
textarea {
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

select {
    background-image: none;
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
