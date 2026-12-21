import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/api/mobile/v1/portal/approvals'
*/
const index840bfc6b3ecf35c6549a6108a65b2eba = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index840bfc6b3ecf35c6549a6108a65b2eba.url(options),
    method: 'get',
})

index840bfc6b3ecf35c6549a6108a65b2eba.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/approvals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/api/mobile/v1/portal/approvals'
*/
index840bfc6b3ecf35c6549a6108a65b2eba.url = (options?: RouteQueryOptions) => {
    return index840bfc6b3ecf35c6549a6108a65b2eba.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/api/mobile/v1/portal/approvals'
*/
index840bfc6b3ecf35c6549a6108a65b2eba.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index840bfc6b3ecf35c6549a6108a65b2eba.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/api/mobile/v1/portal/approvals'
*/
index840bfc6b3ecf35c6549a6108a65b2eba.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index840bfc6b3ecf35c6549a6108a65b2eba.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/api/mobile/v1/portal/approvals'
*/
const index840bfc6b3ecf35c6549a6108a65b2ebaForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index840bfc6b3ecf35c6549a6108a65b2eba.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/api/mobile/v1/portal/approvals'
*/
index840bfc6b3ecf35c6549a6108a65b2ebaForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index840bfc6b3ecf35c6549a6108a65b2eba.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/api/mobile/v1/portal/approvals'
*/
index840bfc6b3ecf35c6549a6108a65b2ebaForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index840bfc6b3ecf35c6549a6108a65b2eba.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index840bfc6b3ecf35c6549a6108a65b2eba.form = index840bfc6b3ecf35c6549a6108a65b2ebaForm
/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/portal/api/approvals'
*/
const index54442ab67dcd9f872beda694711e5791 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index54442ab67dcd9f872beda694711e5791.url(options),
    method: 'get',
})

index54442ab67dcd9f872beda694711e5791.definition = {
    methods: ["get","head"],
    url: '/portal/api/approvals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/portal/api/approvals'
*/
index54442ab67dcd9f872beda694711e5791.url = (options?: RouteQueryOptions) => {
    return index54442ab67dcd9f872beda694711e5791.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/portal/api/approvals'
*/
index54442ab67dcd9f872beda694711e5791.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index54442ab67dcd9f872beda694711e5791.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/portal/api/approvals'
*/
index54442ab67dcd9f872beda694711e5791.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index54442ab67dcd9f872beda694711e5791.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/portal/api/approvals'
*/
const index54442ab67dcd9f872beda694711e5791Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index54442ab67dcd9f872beda694711e5791.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/portal/api/approvals'
*/
index54442ab67dcd9f872beda694711e5791Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index54442ab67dcd9f872beda694711e5791.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::index
* @see app/Http/Controllers/Api/PortalApprovalController.php:27
* @route '/portal/api/approvals'
*/
index54442ab67dcd9f872beda694711e5791Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index54442ab67dcd9f872beda694711e5791.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index54442ab67dcd9f872beda694711e5791.form = index54442ab67dcd9f872beda694711e5791Form

export const index = {
    '/api/mobile/v1/portal/approvals': index840bfc6b3ecf35c6549a6108a65b2eba,
    '/portal/api/approvals': index54442ab67dcd9f872beda694711e5791,
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/approve'
*/
const approve5fc25defd5e8224a7e43ab89897b818c = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve5fc25defd5e8224a7e43ab89897b818c.url(args, options),
    method: 'post',
})

approve5fc25defd5e8224a7e43ab89897b818c.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/approvals/{type}/{id}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/approve'
*/
approve5fc25defd5e8224a7e43ab89897b818c.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        id: args.id,
    }

    return approve5fc25defd5e8224a7e43ab89897b818c.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/approve'
*/
approve5fc25defd5e8224a7e43ab89897b818c.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve5fc25defd5e8224a7e43ab89897b818c.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/approve'
*/
const approve5fc25defd5e8224a7e43ab89897b818cForm = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve5fc25defd5e8224a7e43ab89897b818c.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/approve'
*/
approve5fc25defd5e8224a7e43ab89897b818cForm.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve5fc25defd5e8224a7e43ab89897b818c.url(args, options),
    method: 'post',
})

approve5fc25defd5e8224a7e43ab89897b818c.form = approve5fc25defd5e8224a7e43ab89897b818cForm
/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/portal/api/approvals/{type}/{id}/approve'
*/
const approve5bc2d925c3ffed37f200c92c9b83c804 = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve5bc2d925c3ffed37f200c92c9b83c804.url(args, options),
    method: 'post',
})

approve5bc2d925c3ffed37f200c92c9b83c804.definition = {
    methods: ["post"],
    url: '/portal/api/approvals/{type}/{id}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/portal/api/approvals/{type}/{id}/approve'
*/
approve5bc2d925c3ffed37f200c92c9b83c804.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        id: args.id,
    }

    return approve5bc2d925c3ffed37f200c92c9b83c804.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/portal/api/approvals/{type}/{id}/approve'
*/
approve5bc2d925c3ffed37f200c92c9b83c804.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve5bc2d925c3ffed37f200c92c9b83c804.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/portal/api/approvals/{type}/{id}/approve'
*/
const approve5bc2d925c3ffed37f200c92c9b83c804Form = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve5bc2d925c3ffed37f200c92c9b83c804.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::approve
* @see app/Http/Controllers/Api/PortalApprovalController.php:266
* @route '/portal/api/approvals/{type}/{id}/approve'
*/
approve5bc2d925c3ffed37f200c92c9b83c804Form.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve5bc2d925c3ffed37f200c92c9b83c804.url(args, options),
    method: 'post',
})

approve5bc2d925c3ffed37f200c92c9b83c804.form = approve5bc2d925c3ffed37f200c92c9b83c804Form

export const approve = {
    '/api/mobile/v1/portal/approvals/{type}/{id}/approve': approve5fc25defd5e8224a7e43ab89897b818c,
    '/portal/api/approvals/{type}/{id}/approve': approve5bc2d925c3ffed37f200c92c9b83c804,
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/reject'
*/
const reject24f2022c417a2761958ddeb4ea4d74e5 = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reject24f2022c417a2761958ddeb4ea4d74e5.url(args, options),
    method: 'post',
})

reject24f2022c417a2761958ddeb4ea4d74e5.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/approvals/{type}/{id}/reject',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/reject'
*/
reject24f2022c417a2761958ddeb4ea4d74e5.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        id: args.id,
    }

    return reject24f2022c417a2761958ddeb4ea4d74e5.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/reject'
*/
reject24f2022c417a2761958ddeb4ea4d74e5.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reject24f2022c417a2761958ddeb4ea4d74e5.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/reject'
*/
const reject24f2022c417a2761958ddeb4ea4d74e5Form = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reject24f2022c417a2761958ddeb4ea4d74e5.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/api/mobile/v1/portal/approvals/{type}/{id}/reject'
*/
reject24f2022c417a2761958ddeb4ea4d74e5Form.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reject24f2022c417a2761958ddeb4ea4d74e5.url(args, options),
    method: 'post',
})

reject24f2022c417a2761958ddeb4ea4d74e5.form = reject24f2022c417a2761958ddeb4ea4d74e5Form
/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/portal/api/approvals/{type}/{id}/reject'
*/
const reject6eface30ae18c0bff7709d408c3a895f = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reject6eface30ae18c0bff7709d408c3a895f.url(args, options),
    method: 'post',
})

reject6eface30ae18c0bff7709d408c3a895f.definition = {
    methods: ["post"],
    url: '/portal/api/approvals/{type}/{id}/reject',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/portal/api/approvals/{type}/{id}/reject'
*/
reject6eface30ae18c0bff7709d408c3a895f.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        id: args.id,
    }

    return reject6eface30ae18c0bff7709d408c3a895f.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/portal/api/approvals/{type}/{id}/reject'
*/
reject6eface30ae18c0bff7709d408c3a895f.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reject6eface30ae18c0bff7709d408c3a895f.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/portal/api/approvals/{type}/{id}/reject'
*/
const reject6eface30ae18c0bff7709d408c3a895fForm = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reject6eface30ae18c0bff7709d408c3a895f.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalApprovalController::reject
* @see app/Http/Controllers/Api/PortalApprovalController.php:289
* @route '/portal/api/approvals/{type}/{id}/reject'
*/
reject6eface30ae18c0bff7709d408c3a895fForm.post = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reject6eface30ae18c0bff7709d408c3a895f.url(args, options),
    method: 'post',
})

reject6eface30ae18c0bff7709d408c3a895f.form = reject6eface30ae18c0bff7709d408c3a895fForm

export const reject = {
    '/api/mobile/v1/portal/approvals/{type}/{id}/reject': reject24f2022c417a2761958ddeb4ea4d74e5,
    '/portal/api/approvals/{type}/{id}/reject': reject6eface30ae18c0bff7709d408c3a895f,
}

const PortalApprovalController = { index, approve, reject }

export default PortalApprovalController