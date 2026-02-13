<script setup>
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DeleteUserForm from "./Partials/DeleteUserForm.vue";
import UpdatePasswordForm from "./Partials/UpdatePasswordForm.vue";
import UpdateProfileInformationForm from "./Partials/UpdateProfileInformationForm.vue";
import { Head } from "@inertiajs/vue3";

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Profil" />

    <DashboardLayout>
        <div class="space-y-8">
            <div>
                <h1
                    class="text-3xl font-semibold text-gray-900 dark:text-gray-100"
                >
                    Ustawienia profilu
                </h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">
                    Zarządzaj informacjami o swoim koncie
                </p>
            </div>

            <div class="space-y-6">
                <div
                    class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 lg:p-8"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />
                </div>

                <div
                    class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 lg:p-8"
                >
                    <UpdatePasswordForm />
                </div>

                <div
                    class="rounded-2xl border-2 border-red-200 dark:border-red-900/50 bg-white dark:bg-gray-800 p-6 lg:p-8"
                >
                    <DeleteUserForm />
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
