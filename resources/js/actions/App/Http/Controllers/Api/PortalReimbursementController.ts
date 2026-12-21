import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
const indexa34cba6621ccb96581166e89d7bbf74e = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexa34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'get',
})

indexa34cba6621ccb96581166e89d7bbf74e.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reimbursements',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
indexa34cba6621ccb96581166e89d7bbf74e.url = (options?: RouteQueryOptions) => {
    return indexa34cba6621ccb96581166e89d7bbf74e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
indexa34cba6621ccb96581166e89d7bbf74e.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexa34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
indexa34cba6621ccb96581166e89d7bbf74e.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexa34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
const indexa34cba6621ccb96581166e89d7bbf74eForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
indexa34cba6621ccb96581166e89d7bbf74eForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
indexa34cba6621ccb96581166e89d7bbf74eForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa34cba6621ccb96581166e89d7bbf74e.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexa34cba6621ccb96581166e89d7bbf74e.form = indexa34cba6621ccb96581166e89d7bbf74eForm
/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/portal/api/reimbursements'
*/
const index40cf8170f57ad6c0cfda2bc73db7e62b = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'get',
})

index40cf8170f57ad6c0cfda2bc73db7e62b.definition = {
    methods: ["get","head"],
    url: '/portal/api/reimbursements',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/portal/api/reimbursements'
*/
index40cf8170f57ad6c0cfda2bc73db7e62b.url = (options?: RouteQueryOptions) => {
    return index40cf8170f57ad6c0cfda2bc73db7e62b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/portal/api/reimbursements'
*/
index40cf8170f57ad6c0cfda2bc73db7e62b.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/portal/api/reimbursements'
*/
index40cf8170f57ad6c0cfda2bc73db7e62b.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/portal/api/reimbursements'
*/
const index40cf8170f57ad6c0cfda2bc73db7e62bForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/portal/api/reimbursements'
*/
index40cf8170f57ad6c0cfda2bc73db7e62bForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/portal/api/reimbursements'
*/
index40cf8170f57ad6c0cfda2bc73db7e62bForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index40cf8170f57ad6c0cfda2bc73db7e62b.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index40cf8170f57ad6c0cfda2bc73db7e62b.form = index40cf8170f57ad6c0cfda2bc73db7e62bForm

export const index = {
    '/api/mobile/v1/portal/reimbursements': indexa34cba6621ccb96581166e89d7bbf74e,
    '/portal/api/reimbursements': index40cf8170f57ad6c0cfda2bc73db7e62b,
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
const storea34cba6621ccb96581166e89d7bbf74e = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storea34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'post',
})

storea34cba6621ccb96581166e89d7bbf74e.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/reimbursements',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
storea34cba6621ccb96581166e89d7bbf74e.url = (options?: RouteQueryOptions) => {
    return storea34cba6621ccb96581166e89d7bbf74e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
storea34cba6621ccb96581166e89d7bbf74e.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storea34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
const storea34cba6621ccb96581166e89d7bbf74eForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storea34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
storea34cba6621ccb96581166e89d7bbf74eForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storea34cba6621ccb96581166e89d7bbf74e.url(options),
    method: 'post',
})

storea34cba6621ccb96581166e89d7bbf74e.form = storea34cba6621ccb96581166e89d7bbf74eForm
/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/portal/api/reimbursements'
*/
const store40cf8170f57ad6c0cfda2bc73db7e62b = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'post',
})

store40cf8170f57ad6c0cfda2bc73db7e62b.definition = {
    methods: ["post"],
    url: '/portal/api/reimbursements',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/portal/api/reimbursements'
*/
store40cf8170f57ad6c0cfda2bc73db7e62b.url = (options?: RouteQueryOptions) => {
    return store40cf8170f57ad6c0cfda2bc73db7e62b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/portal/api/reimbursements'
*/
store40cf8170f57ad6c0cfda2bc73db7e62b.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/portal/api/reimbursements'
*/
const store40cf8170f57ad6c0cfda2bc73db7e62bForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/portal/api/reimbursements'
*/
store40cf8170f57ad6c0cfda2bc73db7e62bForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store40cf8170f57ad6c0cfda2bc73db7e62b.url(options),
    method: 'post',
})

store40cf8170f57ad6c0cfda2bc73db7e62b.form = store40cf8170f57ad6c0cfda2bc73db7e62bForm

export const store = {
    '/api/mobile/v1/portal/reimbursements': storea34cba6621ccb96581166e89d7bbf74e,
    '/portal/api/reimbursements': store40cf8170f57ad6c0cfda2bc73db7e62b,
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
const attachment3e286defcbaf8fb5371596372273d164 = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachment3e286defcbaf8fb5371596372273d164.url(args, options),
    method: 'get',
})

attachment3e286defcbaf8fb5371596372273d164.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment3e286defcbaf8fb5371596372273d164.url = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            reimbursement: args[0],
            index: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reimbursement: typeof args.reimbursement === 'object'
        ? args.reimbursement.id
        : args.reimbursement,
        index: args.index,
    }

    return attachment3e286defcbaf8fb5371596372273d164.definition.url
            .replace('{reimbursement}', parsedArgs.reimbursement.toString())
            .replace('{index}', parsedArgs.index.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment3e286defcbaf8fb5371596372273d164.get = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachment3e286defcbaf8fb5371596372273d164.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment3e286defcbaf8fb5371596372273d164.head = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: attachment3e286defcbaf8fb5371596372273d164.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
const attachment3e286defcbaf8fb5371596372273d164Form = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment3e286defcbaf8fb5371596372273d164.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment3e286defcbaf8fb5371596372273d164Form.get = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment3e286defcbaf8fb5371596372273d164.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment3e286defcbaf8fb5371596372273d164Form.head = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment3e286defcbaf8fb5371596372273d164.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

attachment3e286defcbaf8fb5371596372273d164.form = attachment3e286defcbaf8fb5371596372273d164Form
/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/portal/api/reimbursements/{reimbursement}/attachments/{index}'
*/
const attachment31f618e349386149507380000baeb922 = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachment31f618e349386149507380000baeb922.url(args, options),
    method: 'get',
})

attachment31f618e349386149507380000baeb922.definition = {
    methods: ["get","head"],
    url: '/portal/api/reimbursements/{reimbursement}/attachments/{index}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/portal/api/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment31f618e349386149507380000baeb922.url = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            reimbursement: args[0],
            index: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reimbursement: typeof args.reimbursement === 'object'
        ? args.reimbursement.id
        : args.reimbursement,
        index: args.index,
    }

    return attachment31f618e349386149507380000baeb922.definition.url
            .replace('{reimbursement}', parsedArgs.reimbursement.toString())
            .replace('{index}', parsedArgs.index.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/portal/api/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment31f618e349386149507380000baeb922.get = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachment31f618e349386149507380000baeb922.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/portal/api/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment31f618e349386149507380000baeb922.head = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: attachment31f618e349386149507380000baeb922.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/portal/api/reimbursements/{reimbursement}/attachments/{index}'
*/
const attachment31f618e349386149507380000baeb922Form = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment31f618e349386149507380000baeb922.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/portal/api/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment31f618e349386149507380000baeb922Form.get = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment31f618e349386149507380000baeb922.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/portal/api/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment31f618e349386149507380000baeb922Form.head = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment31f618e349386149507380000baeb922.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

attachment31f618e349386149507380000baeb922.form = attachment31f618e349386149507380000baeb922Form

export const attachment = {
    '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}': attachment3e286defcbaf8fb5371596372273d164,
    '/portal/api/reimbursements/{reimbursement}/attachments/{index}': attachment31f618e349386149507380000baeb922,
}

const PortalReimbursementController = { index, store, attachment }

export default PortalReimbursementController