import { describe, it, expect } from 'vitest';
import { getInitials, useInitials } from '@/composables/useInitials';

describe('getInitials', () => {
    it('returns empty string for undefined or empty', () => {
        expect(getInitials()).toBe('');
        expect(getInitials('')).toBe('');
        expect(getInitials('   ')).toBe('');
    });

    it('returns first letter for single name', () => {
        expect(getInitials('Alice')).toBe('A');
    });

    it('returns first and last initial for full name', () => {
        expect(getInitials('Alice Smith')).toBe('AS');
        expect(getInitials('John Doe')).toBe('JD');
    });

    it('returns first and last initial for multiple names', () => {
        expect(getInitials('Mary Jane Watson')).toBe('MW');
    });

    it('trims whitespace', () => {
        expect(getInitials('  Bob  ')).toBe('B');
        expect(getInitials('  Bob  Lee  ')).toBe('BL');
    });
});

describe('useInitials', () => {
    it('exposes getInitials', () => {
        const { getInitials: fn } = useInitials();
        expect(fn).toBe(getInitials);
        expect(fn('Jane Doe')).toBe('JD');
    });
});
