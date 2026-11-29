import {
    test,
    expect,
    configureHyvaDirectoryData,
    loadDirectoryData,
    expectValidDirectoryData,
    expectStoredSection,
    SECTION_NAME,
    withoutDataId,
} from '@yireo-directorydatacache/directory-data';

test.describe('Directory data cache (Hyva)', function () {
    test.beforeEach(async function ({page}) {
        await configureHyvaDirectoryData(page);
    });

    test('returns the directory-data section via customer/section/load', async function ({page}) {
        expectValidDirectoryData(await loadDirectoryData(page));
    });

    test('returns the same data when served from the cache', async function ({page}) {
        const first = await loadDirectoryData(page);
        const second = await loadDirectoryData(page);

        expect(second).toEqual(first);
    });

    test('passes the directory-data section to private-content-loaded', async function ({page, pageErrors}) {
        const expected = await loadDirectoryData(page);

        await page.addInitScript((sectionName: string) => {
            window.addEventListener('private-content-loaded', (event: any) => {
                (window as any).__directoryData = event.detail?.data?.[sectionName];
            });
        }, SECTION_NAME);
        await page.goto('/');

        await expect.poll(async () => withoutDataId(await page.evaluate(() => (window as any).__directoryData)), {
            message: 'directory-data in the private-content-loaded event',
        }).toEqual(expected);
        await expectStoredSection(page, expected);
        expect(await page.evaluate(() => typeof (window as any).require)).toBe('undefined');
        expect(pageErrors).toEqual([]);
    });
});
