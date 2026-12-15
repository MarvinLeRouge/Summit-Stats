import { describe, it, expect, vi, beforeEach } from 'vitest';
import { shallowMount, flushPromises } from '@vue/test-utils';
import axios from 'axios';
import Activities from '@/pages/Activities.vue';
import ActivityDetail from '@/pages/ActivityDetail.vue';
import { markLoggedIn } from '@/helpers/session';

vi.mock('vue-router', () => ({
    useRoute: () => ({ query: {}, params: { id: '7' } }),
    useRouter: () => ({ push: vi.fn() }),
}));
vi.mock('axios', () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock('@/stores/activities', () => ({
    useActivitiesStore: () => ({ fetch: vi.fn(), activities: [], loading: false, lastPage: 1 }),
}));

const activity = (extra = {}) => ({ id: 7, title: 'Col', segments: [], distance_km: 10, ...extra });

describe('write controls by role', () => {
    beforeEach(() => {
        localStorage.clear();
        vi.clearAllMocks();
    });

    it('offers the upload to an owner and hides it from a viewer', () => {
        markLoggedIn('owner');
        expect(shallowMount(Activities).text()).toContain('Importer une sortie');

        markLoggedIn('viewer');
        const wrapper = shallowMount(Activities);
        expect(wrapper.text()).not.toContain('Importer une sortie');
        expect(wrapper.text()).toContain('Aucune sortie partagée avec vous.');
    });

    it('shows recalculate, delete and sharing to the owner', async () => {
        markLoggedIn('owner');
        axios.get.mockResolvedValueOnce({ data: { data: activity({ viewers: [] }) } });

        const wrapper = shallowMount(ActivityDetail);
        await flushPromises();

        expect(wrapper.text()).toContain('Recalculer');
        expect(wrapper.text()).toContain('Supprimer');
        expect(wrapper.findComponent({ name: 'ActivitySharing' }).exists()).toBe(true);
    });

    it('keeps the share list after a recalculation', async () => {
        markLoggedIn('owner');
        axios.get.mockResolvedValueOnce({ data: { data: activity({ viewers: [{ id: 5, name: 'Bea' }] }) } });
        axios.post.mockResolvedValueOnce({ data: { data: activity({ title: 'Col recalculé' }) } });

        const wrapper = shallowMount(ActivityDetail);
        await flushPromises();
        await wrapper
            .findAll('button')
            .find((b) => b.text().includes('Recalculer'))
            .trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain('Col recalculé');
        expect(wrapper.findComponent({ name: 'ActivitySharing' }).props('sharedWith')).toEqual([
            { id: 5, name: 'Bea' },
        ]);
    });

    it('hides recalculate, delete and sharing from a viewer', async () => {
        markLoggedIn('viewer');
        axios.get.mockResolvedValueOnce({ data: { data: activity() } });

        const wrapper = shallowMount(ActivityDetail);
        await flushPromises();

        expect(wrapper.text()).toContain('Col');
        expect(wrapper.text()).not.toContain('Recalculer');
        expect(wrapper.text()).not.toContain('Supprimer');
        expect(wrapper.findComponent({ name: 'ActivitySharing' }).exists()).toBe(false);
    });
});
