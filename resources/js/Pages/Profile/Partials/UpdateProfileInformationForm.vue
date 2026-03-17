<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const photoInput = ref(null);
const photoPreview = ref(null);

const form = useForm({
    full_name: user.value.full_name,
    username: user.value.username,
    email: user.value.email,
    image: null,
    delete_image: false,
    _method: 'patch',
});

const selectNewPhoto = () => {
    photoInput.value.click();
};

const deletePhoto = () => {
    form.delete_image = true;
    form.image = null;
    photoPreview.value = null;
};

const updatePhotoPreview = () => {
    const photo = photoInput.value.files[0];
    if (!photo) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        photoPreview.value = e.target.result;
    };
    reader.readAsDataURL(photo);
    form.image = photo;
};

const clearPhotoFileInput = () => {
    if (photoInput.value?.value) {
        photoInput.value.value = null;
    }
    photoPreview.value = null;
    form.image = null;
};

const submit = () => {
    form.post(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.delete_image = false;
            form.image = null;
            photoPreview.value = null;
            if (photoInput.value) {
                photoInput.value.value = null;
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                Profile Information
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Update your account's profile information and email address.
            </p>
        </header>

        <form
            @submit.prevent="submit"
            class="mt-6 space-y-6"
        >
            <!-- Profile Photo -->
            <div>
                <InputLabel for="image" value="Photo" />

                <input
                    type="file"
                    class="hidden"
                    ref="photoInput"
                    @change="updatePhotoPreview"
                />

                <div class="mt-2 flex items-center space-x-5">
                    <!-- Display Logic: Preview > Existing Photo > Placeholder Icon -->
                    <div class="relative group cursor-pointer" @click="selectNewPhoto">
                        <!-- 1. New Photo Preview -->
                        <div v-if="photoPreview">
                            <span
                                class="block rounded-full h-20 w-20 bg-cover bg-no-repeat bg-center border-2 border-indigo-500 shadow-md transition-all duration-300 transform group-hover:scale-105"
                                :style="'background-image: url(\'' + photoPreview + '\');'"
                            >
                            </span>
                            <button 
                                type="button" 
                                @click.stop="clearPhotoFileInput" 
                                class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full p-1.5 hover:bg-red-600 transition shadow-lg z-10"
                                title="Batal Pilih"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- 2. Existing Photo (Not default) -->
                        <div v-else-if="user.image && user.image !== 'user.png' && !form.delete_image" class="relative">
                            <img 
                                :src="user.image.startsWith('http') ? user.image : '/storage/' + user.image" 
                                :alt="user.full_name" 
                                class="h-20 w-20 object-cover rounded-full border-2 border-gray-200 shadow-sm group-hover:border-indigo-400 transition-all duration-300"
                            >
                            <button 
                                type="button" 
                                @click.stop="deletePhoto" 
                                class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full p-1.5 hover:bg-red-600 transition shadow-lg z-10"
                                title="Hapus Foto"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- 3. Placeholder Icon (Default or Deleted) -->
                        <div v-else class="h-20 w-20 rounded-full bg-indigo-50 flex items-center justify-center border-2 border-dashed border-indigo-200 group-hover:border-indigo-500 group-hover:bg-indigo-100 transition-all duration-300 shadow-inner">
                            <div class="text-indigo-600 font-bold text-xl">
                                {{ user.full_name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2) }}
                            </div>

                            <!-- Tombol Undo (Hanya muncul jika dalam status akan dihapus) -->
                            <button 
                                v-if="form.delete_image"
                                type="button" 
                                @click.stop="form.delete_image = false" 
                                class="absolute -top-1 -right-1 bg-indigo-500 text-white rounded-full p-1.5 hover:bg-indigo-600 transition shadow-lg z-10"
                                title="Urungkan Hapus"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <div class="flex items-center gap-2">
                            <SecondaryButton
                                type="button"
                                @click.prevent="selectNewPhoto"
                                class="text-xs uppercase tracking-widest"
                            >
                                {{ photoPreview || (user.image && user.image !== 'user.png' && !form.delete_image) ? 'Ganti Foto' : 'Unggah Foto' }}
                            </SecondaryButton>
                        </div>
                        <p class="text-[10px] text-gray-500">JPG, PNG atau WebP. Maksimal 2MB.</p>
                    </div>
                </div>

                <InputError :message="form.errors.image" class="mt-2" />
            </div>

            <div>
                <InputLabel for="full_name" value="Full Name" />

                <TextInput
                    id="full_name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.full_name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.full_name" />
            </div>

            <div>
                <InputLabel for="username" value="Username" />

                <TextInput
                    id="username"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.username"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.username" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Save</PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-gray-600"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
