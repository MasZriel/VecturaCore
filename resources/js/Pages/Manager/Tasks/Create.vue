<script setup>
import { Head, Link, usePage, useForm } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed, ref, watch } from "vue";
import {
    Combobox,
    ComboboxInput,
    ComboboxButton,
    ComboboxOptions,
    ComboboxOption,
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from "@headlessui/vue";

const page = usePage();
const props = defineProps({
    project: Array,
    users: Array,
    tasks: Array,
});

const form = useForm({
    project_id: "",
    task_name: "",
    priority: "",
    estimated_hours: "",
    description: "",
    start_date: "",
    end_date: "",
    assigned_to: [],
    dependencies: [],
});


const permissions = computed(() => page.props?.auth.permissions ?? {});

const projectQuery = ref("");
const selectedProject = ref(null);

const filteredProjects = computed(() => {
    return projectQuery.value === ""
        ? props.project
        : props.project.filter((p) =>
              p.project_name
                  .toLowerCase()
                  .includes(projectQuery.value.toLowerCase()),
          );
});

function onProjectSelect(value) {
    selectedProject.value = value;
    form.project_id = value?.id ?? "";
}

const userQuery = ref("");
const selectedUsers = ref([]);

const filteredUsers = computed(() => {
    return userQuery.value === ""
        ? props.users
        : props.users.filter((u) =>
              u.full_name.toLowerCase().includes(userQuery.value.toLowerCase()),
          );
});

function onUsersSelect(value) {
    selectedUsers.value = value;
    form.assigned_to = value.map((u) => u.id);
}

// DEPENDENSI
const dependencyQuery = ref("");
const selectedDependencies = ref([]);

const filteredDependencies = computed(() => {
    return dependencyQuery.value === ""
        ? props.tasks
        : props.tasks.filter((t) =>
              t.task_name.toLowerCase().includes(dependencyQuery.value.toLowerCase()),
          );
});

function onDependenciesSelect(value) {
    selectedDependencies.value = value;
    form.dependencies = value.map((t) => t.id);
}

const priorityOptions = [
    { value: "low", label: "Low" },
    { value: "medium", label: "Medium" },
    { value: "high", label: "High" },
    { value: "urgent", label: "Urgent" },
];
const selectedPriority = ref(null);

function onPrioritySelect(value) {
    selectedPriority.value = value;
    form.priority = value?.value ?? "";
}

function submit() {
    form.post(
        route("tasks.store", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
        }),
    );
}

const estimatedTime = ref({ h: 0, m: 0 });
watch(estimatedTime, (val) => {
    if (val.h > 12) {
        estimatedTime.value.h = 12;
        estimatedTime.value.m = 0;
    }
    if (val.h === 12 && val.m > 0) {
        estimatedTime.value.m = 0;
    }
    if (val.m > 59) estimatedTime.value.m = 59;
    if (val.m < 0) estimatedTime.value.m = 0;
    if (val.h < 0) estimatedTime.value.h = 0;

    form.estimated_hours = estimatedTime.value.h + estimatedTime.value.m / 60;
}, { deep: true });
</script>

<template>
    <Head title="Create Tasks" />
    <AppSidebar>
        <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="text-2xl font-light text-gray-900 tracking-tight">
                    Create New Task
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Add a new task to the project
                </p>
            </div>

            <div
                class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden"
            >
                <form @submit.prevent="submit" class="divide-y divide-gray-200">
                    <div class="p-6 space-y-6">
                        <h2
                            class="text-xs font-semibold text-gray-400 uppercase tracking-wider"
                        >
                            Task Information
                        </h2>

                        <div class="relative">
                            <input
                                id="task_name"
                                type="text"
                                v-model="form.task_name"
                                class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                :class="{
                                    'border-red-500': form.errors.task_name,
                                }"
                                placeholder=" "
                            />
                            <label
                                for="task_name"
                                class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                :class="{
                                    'text-red-500': form.errors.task_name,
                                }"
                            >
                                Task Name
                            </label>
                            <p
                                v-if="form.errors.task_name"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.task_name }}
                            </p>
                        </div>

                        <div class="relative">
                            <label
                                class="block text-xs font-medium text-gray-500 mb-1.5 ml-1"
                            >
                                Select Project
                            </label>
                            <Combobox
                                :model-value="selectedProject"
                                @update:model-value="onProjectSelect"
                            >
                                <div class="relative">
                                    <ComboboxInput
                                        class="w-full h-12 px-4 pr-10 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                        :class="{
                                            'border-red-500':
                                                form.errors.project_id,
                                        }"
                                        :display-value="
                                            (p) => p?.project_name ?? ''
                                        "
                                        @change="
                                            projectQuery = $event.target.value
                                        "
                                        placeholder="Search project..."
                                    />
                                    <ComboboxButton
                                        class="absolute inset-y-0 right-0 flex items-center px-3"
                                    >
                                        <svg
                                            class="w-5 h-5 text-gray-400"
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
                                    </ComboboxButton>

                                    <ComboboxOptions
                                        class="absolute z-50 mt-1 w-full max-h-60 overflow-auto rounded-lg bg-white border border-gray-200 shadow-lg py-1"
                                    >
                                        <div
                                            v-if="filteredProjects.length === 0"
                                            class="px-4 py-3 text-sm text-gray-500"
                                        >
                                            No projects found.
                                        </div>
                                        <ComboboxOption
                                            v-for="p in filteredProjects"
                                            :key="p.id"
                                            :value="p"
                                            v-slot="{ active, selected }"
                                        >
                                            <div
                                                class="cursor-pointer select-none px-4 py-2.5 text-sm flex items-center justify-between"
                                                :class="{
                                                    'bg-gray-100 text-gray-900':
                                                        active,
                                                    'text-gray-700': !active,
                                                }"
                                            >
                                                <span
                                                    :class="{
                                                        'font-medium': selected,
                                                    }"
                                                >
                                                    {{ p.project_name }}
                                                </span>
                                                <svg
                                                    v-if="selected"
                                                    class="w-4 h-4 text-gray-600"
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
                                            </div>
                                        </ComboboxOption>
                                    </ComboboxOptions>
                                </div>
                            </Combobox>
                            <p
                                v-if="form.errors.project_id"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.project_id }}
                            </p>
                        </div>

                        <div class="relative">
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="4"
                                class="peer w-full px-4 py-3 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm resize-y"
                                :class="{
                                    'border-red-500': form.errors.description,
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
                            <p class="text-xs text-gray-400 mt-1.5">
                                Provide a detailed description of the task
                            </p>
                        </div>

                        <div
                            class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center"
                        >
                            <div class="relative">
                                <Listbox
                                    :model-value="selectedPriority"
                                    @update:model-value="onPrioritySelect"
                                >
                                    <div class="relative">
                                        <ListboxButton
                                            class="w-full h-12 px-4 pr-10 text-left text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                            :class="{
                                                'border-red-500':
                                                    form.errors.priority,
                                            }"
                                        >
                                            <span v-if="selectedPriority">{{
                                                selectedPriority.label
                                            }}</span>
                                            <span v-else class="text-gray-400"
                                                >Select priority...</span
                                            >
                                            <span
                                                class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none"
                                            >
                                                <svg
                                                    class="w-5 h-5 text-gray-400"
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
                                            </span>
                                        </ListboxButton>

                                        <ListboxOptions
                                            class="absolute z-50 mt-1 w-full max-h-60 overflow-auto rounded-lg bg-white border border-gray-200 shadow-lg py-1"
                                        >
                                            <ListboxOption
                                                v-for="option in priorityOptions"
                                                :key="option.value"
                                                :value="option"
                                                v-slot="{ active, selected }"
                                            >
                                                <div
                                                    class="cursor-pointer select-none px-4 py-2.5 text-sm flex items-center justify-between"
                                                    :class="{
                                                        'bg-gray-100 text-gray-900':
                                                            active,
                                                        'text-gray-700':
                                                            !active,
                                                    }"
                                                >
                                                    <span
                                                        :class="{
                                                            'font-medium':
                                                                selected,
                                                        }"
                                                    >
                                                        {{ option.label }}
                                                    </span>
                                                    <svg
                                                        v-if="selected"
                                                        class="w-4 h-4 text-gray-600"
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
                                                </div>
                                            </ListboxOption>
                                        </ListboxOptions>
                                    </div>
                                </Listbox>
                                <p
                                    v-if="form.errors.priority"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.priority }}
                                </p>
                            </div>

                            <div class="relative">
                                <div class="flex items-center gap-2 p-1 bg-white border border-gray-300 rounded-lg focus-within:ring-1 focus-within:ring-gray-600 focus-within:border-gray-600 transition-all">
                                    <div class="relative flex-1">
                                        <input
                                            type="number"
                                            v-model.number="estimatedTime.h"
                                            min="0"
                                            max="12"
                                            class="w-full h-10 text-center !border-none !ring-0 !shadow-none focus:!ring-0 focus:!outline-none text-sm font-medium text-gray-900 bg-transparent p-0"
                                            placeholder="0"
                                        />
                                        <span class="absolute top-0 right-1 text-[8px] text-gray-400 uppercase font-bold">Hrs</span>
                                    </div>
                                    <span class="text-gray-300 font-bold">:</span>
                                    <div class="relative flex-1">
                                        <input
                                            type="number"
                                            v-model.number="estimatedTime.m"
                                            min="0"
                                            max="59"
                                            class="w-full h-10 text-center !border-none !ring-0 !shadow-none focus:!ring-0 focus:!outline-none text-sm font-medium text-gray-900 bg-transparent p-0"
                                            placeholder="00"
                                        />
                                        <span class="absolute top-0 right-1 text-[8px] text-gray-400 uppercase font-bold">Min</span>
                                    </div>
                                </div>
                                <label
                                    class="absolute text-[10px] text-gray-500 font-bold uppercase tracking-wider -top-2 left-3 bg-white px-1 z-10"
                                >
                                    Estimated Hours (Max 12h)
                                </label>
                                <p
                                    v-if="form.errors.estimated_hours"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.estimated_hours }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 space-y-6">
                        <h2
                            class="text-xs font-semibold text-gray-400 uppercase tracking-wider"
                        >
                            Task Timeline
                        </h2>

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
                                        'text-red-500': form.errors.start_date,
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
                                        'border-red-500': form.errors.end_date,
                                    }"
                                    placeholder=" "
                                />
                                <label
                                    for="end_date"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{
                                        'text-red-500': form.errors.end_date,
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

                        <p class="text-xs text-gray-400 mt-1">
                            Select the task start and end dates
                        </p>
                    </div>

                    <div class="p-6 space-y-6">
                        <h2
                            class="text-xs font-semibold text-gray-400 uppercase tracking-wider"
                        >
                            Assignment
                        </h2>

                        <div class="relative">
                            <label
                                class="block text-xs font-medium text-gray-500 mb-1.5 ml-1"
                            >
                                Assign to
                            </label>
                            <Combobox
                                :model-value="selectedUsers"
                                @update:model-value="onUsersSelect"
                                multiple
                            >
                                <div class="relative">
                                    <div
                                        class="w-full min-h-[48px] px-4 pr-10 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg focus-within:border-gray-600 focus-within:ring-1 focus-within:ring-gray-600 transition-colors text-sm flex flex-wrap gap-1.5 items-center"
                                        :class="{
                                            'border-red-500':
                                                form.errors.assigned_to,
                                        }"
                                    >
                                        <span
                                            v-for="user in selectedUsers"
                                            :key="user.id"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 text-gray-700 rounded-md text-xs font-medium"
                                        >
                                            {{ user.full_name }}
                                            <button
                                                type="button"
                                                @click="
                                                    onUsersSelect(
                                                        selectedUsers.filter(
                                                            (u) =>
                                                                u.id !==
                                                                user.id,
                                                        ),
                                                    )
                                                "
                                                class="text-gray-400 hover:text-gray-600"
                                            >
                                                <svg
                                                    class="w-3.5 h-3.5"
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
                                            </button>
                                        </span>

                                        <ComboboxInput
                                            class="flex-1 min-w-[120px] !border-none !outline-none p-0 text-sm placeholder-gray-400 shadow-none"
                                            style="box-shadow: none !important"
                                            @change="
                                                userQuery = $event.target.value
                                            "
                                            placeholder="Search users..."
                                        />
                                    </div>

                                    <ComboboxButton
                                        class="absolute inset-y-0 right-0 flex items-center px-3"
                                    >
                                        <svg
                                            class="w-5 h-5 text-gray-400"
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
                                    </ComboboxButton>

                                    <ComboboxOptions
                                        class="absolute z-50 mt-1 w-full max-h-60 overflow-auto rounded-lg bg-white border border-gray-200 shadow-lg py-1"
                                    >
                                        <div
                                            v-if="filteredUsers.length === 0"
                                            class="px-4 py-3 text-sm text-gray-500"
                                        >
                                            No users found.
                                        </div>
                                        <ComboboxOption
                                            v-for="user in filteredUsers"
                                            :key="user.id"
                                            :value="user"
                                            v-slot="{ active, selected }"
                                        >
                                            <div
                                                class="cursor-pointer select-none px-4 py-2.5 text-sm flex items-center justify-between"
                                                :class="{
                                                    'bg-gray-100 text-gray-900':
                                                        active,
                                                    'text-gray-700': !active,
                                                }"
                                            >
                                                <span
                                                    :class="{
                                                        'font-medium': selected,
                                                    }"
                                                >
                                                    {{ user.full_name }}
                                                </span>
                                                <svg
                                                    v-if="selected"
                                                    class="w-4 h-4 text-gray-600"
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
                                            </div>
                                        </ComboboxOption>
                                    </ComboboxOptions>
                                </div>
                            </Combobox>
                            <p
                                v-if="form.errors.assigned_to"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.assigned_to }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1.5">
                                Search and select team members to assign this
                                task
                            </p>
                        </div>
                    </div>

                    <div class="p-6 space-y-6 border-t border-gray-100">
                        <h2
                            class="text-xs font-semibold text-gray-400 uppercase tracking-wider"
                        >
                            Task Dependency
                        </h2>

                        <div class="relative">
                            <label
                                class="block text-xs font-medium text-gray-500 mb-1.5 ml-1"
                            >
                                Depends on (Predecessors)
                            </label>
                            <Combobox
                                :model-value="selectedDependencies"
                                @update:model-value="onDependenciesSelect"
                                multiple
                            >
                                <div class="relative">
                                    <div
                                        class="w-full min-h-[48px] px-4 pr-10 py-2 text-gray-900 bg-white border border-gray-300 rounded-lg focus-within:border-gray-600 focus-within:ring-1 focus-within:ring-gray-600 transition-colors text-sm flex flex-wrap gap-1.5 items-center"
                                        :class="{
                                            'border-red-500':
                                                form.errors.dependencies,
                                        }"
                                    >
                                        <span
                                            v-for="task in selectedDependencies"
                                            :key="task.id"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 text-gray-700 rounded-md text-xs font-medium"
                                        >
                                            {{ task.task_name }}
                                            <button
                                                type="button"
                                                @click="
                                                    onDependenciesSelect(
                                                        selectedDependencies.filter(
                                                            (t) =>
                                                                t.id !==
                                                                task.id,
                                                        ),
                                                    )
                                                "
                                                class="text-gray-400 hover:text-gray-600"
                                            >
                                                <svg
                                                    class="w-3.5 h-3.5"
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
                                            </button>
                                        </span>

                                        <ComboboxInput
                                            class="flex-1 min-w-[120px] !border-none !outline-none p-0 text-sm placeholder-gray-400 shadow-none"
                                            style="box-shadow: none !important"
                                            @change="
                                                dependencyQuery = $event.target.value
                                            "
                                            placeholder="Search tasks..."
                                        />
                                    </div>

                                    <ComboboxButton
                                        class="absolute inset-y-0 right-0 flex items-center px-3"
                                    >
                                        <svg
                                            class="w-5 h-5 text-gray-400"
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
                                    </ComboboxButton>

                                    <ComboboxOptions
                                        class="absolute z-50 mt-1 w-full max-h-60 overflow-auto rounded-lg bg-white border border-gray-200 shadow-lg py-1"
                                    >
                                        <div
                                            v-if="filteredDependencies.length === 0"
                                            class="px-4 py-3 text-sm text-gray-500"
                                        >
                                            No tasks found.
                                        </div>
                                        <ComboboxOption
                                            v-for="task in filteredDependencies"
                                            :key="task.id"
                                            :value="task"
                                            v-slot="{ active, selected }"
                                        >
                                            <div
                                                class="cursor-pointer select-none px-4 py-2.5 text-sm flex items-center justify-between"
                                                :class="{
                                                    'bg-gray-100 text-gray-900':
                                                        active,
                                                    'text-gray-700': !active,
                                                }"
                                            >
                                                <span
                                                    :class="{
                                                        'font-medium': selected,
                                                    }"
                                                >
                                                    {{ task.task_name }}
                                                </span>
                                                <svg
                                                    v-if="selected"
                                                    class="w-4 h-4 text-gray-600"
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
                                            </div>
                                        </ComboboxOption>
                                    </ComboboxOptions>
                                </div>
                            </Combobox>
                            <p
                                v-if="form.errors.dependencies"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.dependencies }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1.5">
                                Select tasks that must be finished before this task can start
                            </p>
                        </div>
                    </div>

                    <div
                        class="px-6 py-4 bg-gray-50 flex items-center justify-between"
                    >
                        <Link
                            prefetch
                            :href="
                                route('tasks.index', {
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
                                @click="
                                    form.reset();
                                    selectedProject = null;
                                    selectedPriority = null;
                                    selectedUsers = [];
                                    estimatedTime = '00:00';
                                "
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
                                    Creating...
                                </span>
                                <span v-else>Create Task</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <p class="text-xs text-gray-400 mt-4 text-center">
                All fields are required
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

textarea.peer:placeholder-shown ~ label {
    top: 0.75rem;
}

textarea.peer:focus ~ label,
textarea.peer:not(:placeholder-shown) ~ label {
    top: 0rem;
}

input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type="number"] {
    -moz-appearance: textfield;
}

input:focus,
select:focus,
textarea:focus {
    outline: none;
    border-color: #4b5563;
    box-shadow: 0 0 0 1px #4b5563;
}

input.combobox-input,
input.combobox-input:focus,
input.combobox-input:active,
input.combobox-input:hover {
    border: none !important;
    box-shadow: none !important;
    outline: none !important;
}

input[type="date"] {
    color-scheme: light;
}

input[type="date"]::-webkit-calendar-picker-indicator {
    opacity: 0.5;
    cursor: pointer;
}

input[type="date"]::-webkit-calendar-picker-indicator:hover {
    opacity: 1;
}

select {
    background-image: none;
}
</style>
