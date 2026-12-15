<template>
    <div class="bg-white rounded-lg shadow-sm border p-4 mb-6">
        <h2 class="font-semibold text-gray-700 text-sm mb-3">Partagé avec</h2>
        <p v-if="error" role="alert" class="text-red-500 text-sm mb-2">{{ error }}</p>
        <p v-if="loaded && viewers.length === 0" class="text-gray-400 text-sm">
            Aucun compte lecteur. Créez-en un avec <code>php artisan viewer:create</code>.
        </p>
        <div class="flex flex-wrap gap-4">
            <label v-for="viewer in viewers" :key="viewer.id" class="flex items-center gap-2 text-sm text-gray-700">
                <input v-model="selected" type="checkbox" :value="viewer.id" :disabled="saving" @change="save" />
                <span>{{ viewer.name }}</span>
                <span class="text-gray-400">{{ viewer.email }}</span>
            </label>
        </div>
    </div>
</template>

<script setup>
/**
 * Owner-only panel choosing which viewer accounts may read an activity.
 *
 * Loads the viewer accounts from GET /api/viewers and saves the whole selection with
 * PUT /api/activities/{id}/viewers on every change. A failed save restores the last saved selection.
 */
import { ref, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    /** Id of the activity being shared. */
    activityId: { type: Number, required: true },
    /** Viewers the activity is currently shared with ({ id, name }), as returned by the activity detail. */
    sharedWith: { type: Array, default: () => [] },
});

const viewers = ref([]);
const selected = ref(props.sharedWith.map((viewer) => viewer.id));
const loaded = ref(false);
const saving = ref(false);
const error = ref('');
let saved = [...selected.value];

onMounted(async () => {
    try {
        const { data } = await axios.get('/viewers');
        viewers.value = data.data;
        loaded.value = true;
    } catch {
        error.value = 'Impossible de charger les comptes lecteurs.';
    }
});

/**
 * Sends the current selection, or restores the last saved one when the request fails.
 *
 * @returns {Promise<void>}
 */
const save = async () => {
    saving.value = true;
    error.value = '';
    try {
        await axios.put(`/activities/${props.activityId}/viewers`, { viewer_ids: selected.value });
        saved = [...selected.value];
    } catch {
        selected.value = [...saved];
        error.value = "Le partage n'a pas pu être enregistré. Réessayez.";
    } finally {
        saving.value = false;
    }
};
</script>
