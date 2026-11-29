import {
    test,
    expect,
    configureDirectoryData,
    loadDirectoryData,
    expectValidDirectoryData,
    expectStoredSection,
    PRODUCT_SKU,
    SECTION_NAME,
    withoutDataId,
} from '@yireo-directorydatacache/directory-data';

test.describe('Directory data cache (Luma)', function () {
    test.beforeEach(async function ({page}) {
        await configureDirectoryData(page);
    });

    test('returns the directory-data section via customer/section/load', async function ({page}) {
        expectValidDirectoryData(await loadDirectoryData(page));
    });

    test('returns the same data when served from the cache', async function ({page}) {
        const first = await loadDirectoryData(page);
        const second = await loadDirectoryData(page);

        expect(second).toEqual(first);
    });

    test('stores the directory-data section in the browser', async function ({page, pageErrors}) {
        const expected = await loadDirectoryData(page);

        await page.goto('/');
        await page.evaluate(() => new Promise<void>((resolve, reject) => {
            (window as any).require(['Magento_Customer/js/customer-data'], (customerData: any) => {
                try {
                    customerData.reload(['directory-data'], false).done(() => resolve());
                } catch (error) {
                    reject(error);
                }
            });
        }));

        await expectStoredSection(page, expected);
        expect(pageErrors).toEqual([]);
    });

    test('reloads the directory-data section after adding a product to the cart', async function ({page, pageErrors}) {
        const expected = await loadDirectoryData(page);

        await page.goto('/' + PRODUCT_SKU + '.html');
        const sectionResponse = page.waitForResponse(response =>
            response.url().includes('/customer/section/load') && response.url().includes(SECTION_NAME)
        );
        await page.locator('#product-addtocart-button').click();

        const response = await sectionResponse;
        expect(response.status()).toBe(200);
        expect(withoutDataId((await response.json())[SECTION_NAME])).toEqual(expected);
        await expectStoredSection(page, expected);
        expect(pageErrors).toEqual([]);
    });
});
