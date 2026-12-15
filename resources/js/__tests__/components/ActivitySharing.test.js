import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import axios from 'axios';
import ActivitySharing from '@/components/ActivitySharing.vue';

vi.mock('axios', () => ({
    default: { get: vi.fn(), put: vi.fn() },
}));

const viewers = [
    { id: 3, name: 'Al', email: 'al@example.com' },
    { id: 5, name: 'Bea', email: 'bea@example.com' },
];

const mountSharing = async (shared = [{ id: 5, name: 'Bea' }]) => {
    const wrapper = mount(ActivitySharing, { props: { activityId: 7, sharedWith: shared } });
    await flushPromises();
    return wrapper;
};

const checkbox = (wrapper, id) => wrapper.find(`input[value="${id}"]`);

describe('ActivitySharing', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        axios.get.mockResolvedValue({ data: { data: viewers } });
    });

    it('lists the viewers with the current shares ticked', async () => {
        const wrapper = await mountSharing();

        expect(axios.get).toHaveBeenCalledWith('/viewers');
        expect(wrapper.text()).toContain('Al');
        expect(checkbox(wrapper, 3).element.checked).toBe(false);
        expect(checkbox(wrapper, 5).element.checked).toBe(true);
    });

    it('says so when no viewer account exists', async () => {
        axios.get.mockResolvedValueOnce({ data: { data: [] } });
        const wrapper = await mountSharing([]);

        expect(wrapper.text()).toContain('Aucun compte lecteur');
        expect(wrapper.find('input').exists()).toBe(false);
    });

    it('sends the full share list when a box is ticked', async () => {
        axios.put.mockResolvedValueOnce({ data: { data: [] } });
        const wrapper = await mountSharing();

        await checkbox(wrapper, 3).setValue(true);
        await flushPromises();

        expect(axios.put).toHaveBeenCalledWith('/activities/7/viewers', { viewer_ids: [5, 3] });
        expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    });

    it('restores the previous shares and shows an error when saving fails', async () => {
        axios.put.mockRejectedValueOnce(new Error('500'));
        const wrapper = await mountSharing();

        await checkbox(wrapper, 5).setValue(false);
        await flushPromises();

        expect(axios.put).toHaveBeenCalledWith('/activities/7/viewers', { viewer_ids: [] });
        expect(checkbox(wrapper, 5).element.checked).toBe(true);
        expect(wrapper.find('[role="alert"]').text()).toContain("Le partage n'a pas pu");
    });

    it('shows an error when the viewers cannot be loaded', async () => {
        axios.get.mockRejectedValueOnce(new Error('500'));
        const wrapper = await mountSharing();

        expect(wrapper.find('[role="alert"]').text()).toContain('Impossible de charger');
    });
});
