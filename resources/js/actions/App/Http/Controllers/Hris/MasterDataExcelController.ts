import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::savingInitialTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:41
* @route '/hris/company-savings/initial-template'
*/
export const savingInitialTemplate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: savingInitialTemplate.url(options),
    method: 'get',
})

savingInitialTemplate.definition = {
    methods: ["get","head"],
    url: '/hris/company-savings/initial-template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::savingInitialTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:41
* @route '/hris/company-savings/initial-template'
*/
savingInitialTemplate.url = (options?: RouteQueryOptions) => {
    return savingInitialTemplate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::savingInitialTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:41
* @route '/hris/company-savings/initial-template'
*/
savingInitialTemplate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: savingInitialTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::savingInitialTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:41
* @route '/hris/company-savings/initial-template'
*/
savingInitialTemplate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: savingInitialTemplate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::savingInitialTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:41
* @route '/hris/company-savings/initial-template'
*/
const savingInitialTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: savingInitialTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::savingInitialTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:41
* @route '/hris/company-savings/initial-template'
*/
savingInitialTemplateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: savingInitialTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::savingInitialTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:41
* @route '/hris/company-savings/initial-template'
*/
savingInitialTemplateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: savingInitialTemplate.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

savingInitialTemplate.form = savingInitialTemplateForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:46
* @route '/hris/company-savings/initial-export'
*/
export const exportSavingInitial = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportSavingInitial.url(options),
    method: 'get',
})

exportSavingInitial.definition = {
    methods: ["get","head"],
    url: '/hris/company-savings/initial-export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:46
* @route '/hris/company-savings/initial-export'
*/
exportSavingInitial.url = (options?: RouteQueryOptions) => {
    return exportSavingInitial.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:46
* @route '/hris/company-savings/initial-export'
*/
exportSavingInitial.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportSavingInitial.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:46
* @route '/hris/company-savings/initial-export'
*/
exportSavingInitial.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportSavingInitial.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:46
* @route '/hris/company-savings/initial-export'
*/
const exportSavingInitialForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportSavingInitial.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:46
* @route '/hris/company-savings/initial-export'
*/
exportSavingInitialForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportSavingInitial.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:46
* @route '/hris/company-savings/initial-export'
*/
exportSavingInitialForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportSavingInitial.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportSavingInitial.form = exportSavingInitialForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:51
* @route '/hris/company-savings/initial-import'
*/
export const importSavingInitial = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importSavingInitial.url(options),
    method: 'post',
})

importSavingInitial.definition = {
    methods: ["post"],
    url: '/hris/company-savings/initial-import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:51
* @route '/hris/company-savings/initial-import'
*/
importSavingInitial.url = (options?: RouteQueryOptions) => {
    return importSavingInitial.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:51
* @route '/hris/company-savings/initial-import'
*/
importSavingInitial.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importSavingInitial.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:51
* @route '/hris/company-savings/initial-import'
*/
const importSavingInitialForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importSavingInitial.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importSavingInitial
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:51
* @route '/hris/company-savings/initial-import'
*/
importSavingInitialForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importSavingInitial.url(options),
    method: 'post',
})

importSavingInitial.form = importSavingInitialForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::compensationTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
export const compensationTemplate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: compensationTemplate.url(options),
    method: 'get',
})

compensationTemplate.definition = {
    methods: ["get","head"],
    url: '/hris/payrolls/compensation/import-template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::compensationTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
compensationTemplate.url = (options?: RouteQueryOptions) => {
    return compensationTemplate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::compensationTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
compensationTemplate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: compensationTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::compensationTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
compensationTemplate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: compensationTemplate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::compensationTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
const compensationTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: compensationTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::compensationTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
compensationTemplateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: compensationTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::compensationTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:17
* @route '/hris/payrolls/compensation/import-template'
*/
compensationTemplateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: compensationTemplate.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

compensationTemplate.form = compensationTemplateForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
export const exportCompensation = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportCompensation.url(options),
    method: 'get',
})

exportCompensation.definition = {
    methods: ["get","head"],
    url: '/hris/payrolls/compensation/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportCompensation.url = (options?: RouteQueryOptions) => {
    return exportCompensation.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportCompensation.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportCompensation.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportCompensation.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportCompensation.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
const exportCompensationForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportCompensation.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportCompensationForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportCompensation.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:22
* @route '/hris/payrolls/compensation/export'
*/
exportCompensationForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportCompensation.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportCompensation.form = exportCompensationForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
export const importCompensation = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importCompensation.url(options),
    method: 'post',
})

importCompensation.definition = {
    methods: ["post"],
    url: '/hris/payrolls/compensation/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
importCompensation.url = (options?: RouteQueryOptions) => {
    return importCompensation.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
importCompensation.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importCompensation.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
const importCompensationForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importCompensation.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importCompensation
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:27
* @route '/hris/payrolls/compensation/import'
*/
importCompensationForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importCompensation.url(options),
    method: 'post',
})

importCompensation.form = importCompensationForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::leaveBalanceTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
export const leaveBalanceTemplate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leaveBalanceTemplate.url(options),
    method: 'get',
})

leaveBalanceTemplate.definition = {
    methods: ["get","head"],
    url: '/hris/leaves/balances/import-template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::leaveBalanceTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
leaveBalanceTemplate.url = (options?: RouteQueryOptions) => {
    return leaveBalanceTemplate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::leaveBalanceTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
leaveBalanceTemplate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leaveBalanceTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::leaveBalanceTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
leaveBalanceTemplate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: leaveBalanceTemplate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::leaveBalanceTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
const leaveBalanceTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leaveBalanceTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::leaveBalanceTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
leaveBalanceTemplateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leaveBalanceTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::leaveBalanceTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
leaveBalanceTemplateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leaveBalanceTemplate.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

leaveBalanceTemplate.form = leaveBalanceTemplateForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
export const exportLeaveBalance = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportLeaveBalance.url(options),
    method: 'get',
})

exportLeaveBalance.definition = {
    methods: ["get","head"],
    url: '/hris/leaves/balances/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportLeaveBalance.url = (options?: RouteQueryOptions) => {
    return exportLeaveBalance.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportLeaveBalance.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportLeaveBalance.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportLeaveBalance.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportLeaveBalance.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
const exportLeaveBalanceForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportLeaveBalance.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportLeaveBalanceForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportLeaveBalance.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportLeaveBalanceForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportLeaveBalance.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportLeaveBalance.form = exportLeaveBalanceForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
export const importLeaveBalance = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importLeaveBalance.url(options),
    method: 'post',
})

importLeaveBalance.definition = {
    methods: ["post"],
    url: '/hris/leaves/balances/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
importLeaveBalance.url = (options?: RouteQueryOptions) => {
    return importLeaveBalance.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
importLeaveBalance.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importLeaveBalance.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
const importLeaveBalanceForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importLeaveBalance.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importLeaveBalance
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
importLeaveBalanceForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importLeaveBalance.url(options),
    method: 'post',
})

importLeaveBalance.form = importLeaveBalanceForm

const MasterDataExcelController = { savingInitialTemplate, exportSavingInitial, importSavingInitial, compensationTemplate, exportCompensation, importCompensation, leaveBalanceTemplate, exportLeaveBalance, importLeaveBalance }

export default MasterDataExcelController