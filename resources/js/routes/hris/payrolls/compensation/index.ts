import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
export const importTemplate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: importTemplate.url(options),
    method: 'get',
})

importTemplate.definition = {
    methods: ["get","head"],
    url: '/hris/payrolls/compensation/import-template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
importTemplate.url = (options?: RouteQueryOptions) => {
    return importTemplate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
importTemplate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: importTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
importTemplate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: importTemplate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
const importTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
importTemplateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
importTemplateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importTemplate.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

importTemplate.form = importTemplateForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/hris/payrolls/compensation/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
const exportMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportMethod.form = exportMethodForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
export const importMethod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

importMethod.definition = {
    methods: ["post"],
    url: '/hris/payrolls/compensation/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
importMethod.url = (options?: RouteQueryOptions) => {
    return importMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
importMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
const importMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
importMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importMethod.url(options),
    method: 'post',
})

importMethod.form = importMethodForm

const compensation = {
    importTemplate: Object.assign(importTemplate, importTemplate),
    export: Object.assign(exportMethod, exportMethod),
    import: Object.assign(importMethod, importMethod),
}

export default compensation