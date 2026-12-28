import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::index
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:22
* @route '/hris/leaves/balances'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/leaves/balances',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::index
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:22
* @route '/hris/leaves/balances'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::index
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:22
* @route '/hris/leaves/balances'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::index
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:22
* @route '/hris/leaves/balances'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::index
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:22
* @route '/hris/leaves/balances'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::index
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:22
* @route '/hris/leaves/balances'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::index
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:22
* @route '/hris/leaves/balances'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
export const importTemplate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: importTemplate.url(options),
    method: 'get',
})

importTemplate.definition = {
    methods: ["get","head"],
    url: '/hris/leaves/balances/import-template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
importTemplate.url = (options?: RouteQueryOptions) => {
    return importTemplate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
importTemplate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: importTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
importTemplate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: importTemplate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
const importTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
*/
importTemplateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importTemplate
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:70
* @route '/hris/leaves/balances/import-template'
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
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/hris/leaves/balances/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
const exportMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
*/
exportMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::exportMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:77
* @route '/hris/leaves/balances/export'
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
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
export const importMethod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

importMethod.definition = {
    methods: ["post"],
    url: '/hris/leaves/balances/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
importMethod.url = (options?: RouteQueryOptions) => {
    return importMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
importMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
const importMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\MasterDataExcelController::importMethod
* @see app/Http/Controllers/Hris/MasterDataExcelController.php:84
* @route '/hris/leaves/balances/import'
*/
importMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importMethod.url(options),
    method: 'post',
})

importMethod.form = importMethodForm

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::initialize
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:123
* @route '/hris/leaves/balances/initialize'
*/
export const initialize = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: initialize.url(options),
    method: 'post',
})

initialize.definition = {
    methods: ["post"],
    url: '/hris/leaves/balances/initialize',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::initialize
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:123
* @route '/hris/leaves/balances/initialize'
*/
initialize.url = (options?: RouteQueryOptions) => {
    return initialize.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::initialize
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:123
* @route '/hris/leaves/balances/initialize'
*/
initialize.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: initialize.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::initialize
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:123
* @route '/hris/leaves/balances/initialize'
*/
const initializeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: initialize.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::initialize
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:123
* @route '/hris/leaves/balances/initialize'
*/
initializeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: initialize.url(options),
    method: 'post',
})

initialize.form = initializeForm

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::accrue
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:152
* @route '/hris/leaves/balances/accrue'
*/
export const accrue = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: accrue.url(options),
    method: 'post',
})

accrue.definition = {
    methods: ["post"],
    url: '/hris/leaves/balances/accrue',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::accrue
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:152
* @route '/hris/leaves/balances/accrue'
*/
accrue.url = (options?: RouteQueryOptions) => {
    return accrue.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::accrue
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:152
* @route '/hris/leaves/balances/accrue'
*/
accrue.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: accrue.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::accrue
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:152
* @route '/hris/leaves/balances/accrue'
*/
const accrueForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: accrue.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::accrue
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:152
* @route '/hris/leaves/balances/accrue'
*/
accrueForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: accrue.url(options),
    method: 'post',
})

accrue.form = accrueForm

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::adjust
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:172
* @route '/hris/leaves/balances/{employee}/adjust'
*/
export const adjust = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: adjust.url(args, options),
    method: 'put',
})

adjust.definition = {
    methods: ["put"],
    url: '/hris/leaves/balances/{employee}/adjust',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::adjust
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:172
* @route '/hris/leaves/balances/{employee}/adjust'
*/
adjust.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return adjust.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::adjust
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:172
* @route '/hris/leaves/balances/{employee}/adjust'
*/
adjust.put = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: adjust.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::adjust
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:172
* @route '/hris/leaves/balances/{employee}/adjust'
*/
const adjustForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: adjust.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::adjust
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:172
* @route '/hris/leaves/balances/{employee}/adjust'
*/
adjustForm.put = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: adjust.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

adjust.form = adjustForm

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::encash
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:197
* @route '/hris/leaves/balances/{employee}/encash'
*/
export const encash = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: encash.url(args, options),
    method: 'post',
})

encash.definition = {
    methods: ["post"],
    url: '/hris/leaves/balances/{employee}/encash',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::encash
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:197
* @route '/hris/leaves/balances/{employee}/encash'
*/
encash.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return encash.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::encash
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:197
* @route '/hris/leaves/balances/{employee}/encash'
*/
encash.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: encash.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::encash
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:197
* @route '/hris/leaves/balances/{employee}/encash'
*/
const encashForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: encash.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::encash
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:197
* @route '/hris/leaves/balances/{employee}/encash'
*/
encashForm.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: encash.url(args, options),
    method: 'post',
})

encash.form = encashForm

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::ledger
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:234
* @route '/hris/leaves/balances/{employee}/ledger'
*/
export const ledger = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ledger.url(args, options),
    method: 'get',
})

ledger.definition = {
    methods: ["get","head"],
    url: '/hris/leaves/balances/{employee}/ledger',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::ledger
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:234
* @route '/hris/leaves/balances/{employee}/ledger'
*/
ledger.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return ledger.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::ledger
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:234
* @route '/hris/leaves/balances/{employee}/ledger'
*/
ledger.get = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ledger.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::ledger
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:234
* @route '/hris/leaves/balances/{employee}/ledger'
*/
ledger.head = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ledger.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::ledger
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:234
* @route '/hris/leaves/balances/{employee}/ledger'
*/
const ledgerForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ledger.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::ledger
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:234
* @route '/hris/leaves/balances/{employee}/ledger'
*/
ledgerForm.get = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ledger.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\LeaveBalanceController::ledger
* @see app/Http/Controllers/Hris/LeaveBalanceController.php:234
* @route '/hris/leaves/balances/{employee}/ledger'
*/
ledgerForm.head = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ledger.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ledger.form = ledgerForm

const balances = {
    index: Object.assign(index, index),
    importTemplate: Object.assign(importTemplate, importTemplate),
    export: Object.assign(exportMethod, exportMethod),
    import: Object.assign(importMethod, importMethod),
    initialize: Object.assign(initialize, initialize),
    accrue: Object.assign(accrue, accrue),
    adjust: Object.assign(adjust, adjust),
    encash: Object.assign(encash, encash),
    ledger: Object.assign(ledger, ledger),
}

export default balances