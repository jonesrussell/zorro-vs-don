import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import InputError from '@/components/InputError.vue';

describe('InputError', () => {
    it('hides content when message is undefined', () => {
        const wrapper = mount(InputError);
        expect(wrapper.get('div').isVisible()).toBe(false);
    });

    it('hides content when message is empty', () => {
        const wrapper = mount(InputError, { props: { message: '' } });
        expect(wrapper.get('div').isVisible()).toBe(false);
    });

    it('renders message when provided', () => {
        const wrapper = mount(InputError, {
            props: { message: 'This field is required.' },
        });
        expect(wrapper.find('p').text()).toBe('This field is required.');
    });

    it('uses error styling classes', () => {
        const wrapper = mount(InputError, {
            props: { message: 'Error' },
        });
        const p = wrapper.find('p');
        expect(p.classes()).toContain('text-sm');
        expect(p.classes()).toContain('text-red-600');
    });
});
