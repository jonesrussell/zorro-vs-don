import { describe, it, expect } from 'vitest';
import { cn, toUrl } from '@/lib/utils';

describe('cn', () => {
    it('merges class names', () => {
        expect(cn('foo', 'bar')).toBe('foo bar');
    });

    it('handles conditional classes', () => {
        expect(cn('base', false && 'hidden', true && 'block')).toBe(
            'base block',
        );
    });

    it('merges tailwind classes correctly', () => {
        expect(cn('p-4', 'p-2')).toBe('p-2');
    });
});

describe('toUrl', () => {
    it('returns string href as-is', () => {
        expect(toUrl('/dashboard')).toBe('/dashboard');
    });

    it('returns url from link object', () => {
        expect(toUrl({ url: '/comic/foo', method: 'get' })).toBe('/comic/foo');
    });
});
