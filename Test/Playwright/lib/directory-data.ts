import {test as baseTest, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const SECTION_NAME = 'directory-data';
export const SECTION_URL = '/customer/section/load/?sections=' + SECTION_NAME + '&force_new_section_timestamp=true';

export const PRODUCT_SKU = 'yireo-directory-data-cache-product';

export type DirectoryData = Record<string, { name: string, regions?: Record<string, { code: string, name: string }> }>;

const token = () => process.env.TEST_TOKEN;

export async function configureDirectoryData(page: Page, theme: string = LUMA_THEME) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({
                theme,
                product: {sku: PRODUCT_SKU, name: 'Yireo DirectoryDataCache Product', price: 10},
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    baseTest.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);

    const productErrors: string[] = data.result?.product?.errors ?? [];
    expect(productErrors, 'Configure product errors').toEqual([]);
}

export async function configureHyvaDirectoryData(page: Page) {
    await configureDirectoryData(page, HYVA_THEME);
}

export async function loadDirectoryData(page: Page): Promise<DirectoryData> {
    const response = await page.request.get(SECTION_URL);
    expect(response.status(), 'customer/section/load status').toBe(200);

    const data = await response.json();
    expect(data[SECTION_NAME], 'directory-data section').toBeDefined();

    return withoutDataId(data[SECTION_NAME]) as DirectoryData;
}

export function withoutDataId(section: any): DirectoryData | undefined {
    if (!section) {
        return undefined;
    }

    const {data_id, ...data} = section;
    return data;
}

export function expectValidDirectoryData(data: DirectoryData) {
    expect(data.US?.name, 'Name of US').toBe('United States');
    expect(data.NL?.name, 'Name of NL').toBe('Netherlands');
    expect(Object.values(data.US?.regions ?? {}), 'Regions of US').toContainEqual({code: 'TX', name: 'Texas'});
}

export async function getStoredSection(page: Page): Promise<DirectoryData | undefined> {
    return page.evaluate((sectionName: string) => {
        const storage = JSON.parse(window.localStorage.getItem('mage-cache-storage') || '{}');
        return storage[sectionName];
    }, SECTION_NAME).then(withoutDataId);
}

export async function expectStoredSection(page: Page, expected: DirectoryData) {
    await expect.poll(() => getStoredSection(page), {message: 'directory-data in mage-cache-storage'}).toEqual(expected);
}

export const test = baseTest.extend<{ pageErrors: string[] }>({
    pageErrors: async ({page}, use) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await use(pageErrors);
    },
});

export {expect};
