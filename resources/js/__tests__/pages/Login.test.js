import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import axios from 'axios';
import Login from '@/pages/Login.vue';

const push = vi.fn();
vi.mock('vue-router', () => ({ useRouter: () => ({ push }) }));
vi.mock('axios', () => ({
    default: { defaults: { headers: { common: {} } }, post: vi.fn() },
}));

const fill = async (wrapper, email, password) => {
    await wrapper.find('#login-email').setValue(email);
    await wrapper.find('#login-password').setValue(password);
};

describe('Login', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        localStorage.clear();
        axios.defaults.headers.common = {};
    });

    it('keeps the button disabled until both fields are filled', async () => {
        const wrapper = mount(Login);
        const button = wrapper.find('button');

        expect(button.element.disabled).toBe(true);
        await wrapper.find('#login-email').setValue('ada@example.com');
        expect(button.element.disabled).toBe(true);
        await wrapper.find('#login-password').setValue('secret123');
        expect(button.element.disabled).toBe(false);
    });

    it('sends email and password, stores the token and opens the dashboard', async () => {
        axios.post.mockResolvedValueOnce({ data: { data: { token: 'tok-1' } } });
        const wrapper = mount(Login);

        await fill(wrapper, ' ada@example.com ', 'secret123');
        await wrapper.find('button').trigger('click');
        await flushPromises();

        expect(axios.post).toHaveBeenCalledWith('login', { email: 'ada@example.com', password: 'secret123' });
        expect(localStorage.getItem('sanctum_token')).toBe('tok-1');
        expect(axios.defaults.headers.common.Authorization).toBe('Bearer tok-1');
        expect(push).toHaveBeenCalledWith('/');
    });

    it('submits with Enter from the password field', async () => {
        axios.post.mockResolvedValueOnce({ data: { data: { token: 'tok-2' } } });
        const wrapper = mount(Login);

        await fill(wrapper, 'ada@example.com', 'secret123');
        await wrapper.find('#login-password').trigger('keyup.enter');
        await flushPromises();

        expect(axios.post).toHaveBeenCalledOnce();
    });

    it('does not submit with a missing field', async () => {
        const wrapper = mount(Login);

        await wrapper.find('#login-password').setValue('secret123');
        await wrapper.find('#login-password').trigger('keyup.enter');

        expect(axios.post).not.toHaveBeenCalled();
    });

    it.each([
        [401, 'Email ou mot de passe incorrect.'],
        [500, 'Une erreur est survenue. Veuillez réessayer.'],
    ])('shows the message for a %i answer', async (status, message) => {
        axios.post.mockRejectedValueOnce({ response: { status } });
        const wrapper = mount(Login);

        await fill(wrapper, 'ada@example.com', 'wrong');
        await wrapper.find('button').trigger('click');
        await flushPromises();

        expect(wrapper.find('[role="alert"]').text()).toBe(message);
        expect(localStorage.getItem('sanctum_token')).toBeNull();
        expect(push).not.toHaveBeenCalled();
    });
});
