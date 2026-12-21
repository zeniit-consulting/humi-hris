import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/api/mobile/v1/portal/announcements'
*/
const announcements3440881009a0bef12853f781a9951f41 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: announcements3440881009a0bef12853f781a9951f41.url(options),
    method: 'get',
})

announcements3440881009a0bef12853f781a9951f41.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/announcements',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/api/mobile/v1/portal/announcements'
*/
announcements3440881009a0bef12853f781a9951f41.url = (options?: RouteQueryOptions) => {
    return announcements3440881009a0bef12853f781a9951f41.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/api/mobile/v1/portal/announcements'
*/
announcements3440881009a0bef12853f781a9951f41.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: announcements3440881009a0bef12853f781a9951f41.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/api/mobile/v1/portal/announcements'
*/
announcements3440881009a0bef12853f781a9951f41.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: announcements3440881009a0bef12853f781a9951f41.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/api/mobile/v1/portal/announcements'
*/
const announcements3440881009a0bef12853f781a9951f41Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: announcements3440881009a0bef12853f781a9951f41.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/api/mobile/v1/portal/announcements'
*/
announcements3440881009a0bef12853f781a9951f41Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: announcements3440881009a0bef12853f781a9951f41.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/api/mobile/v1/portal/announcements'
*/
announcements3440881009a0bef12853f781a9951f41Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: announcements3440881009a0bef12853f781a9951f41.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

announcements3440881009a0bef12853f781a9951f41.form = announcements3440881009a0bef12853f781a9951f41Form
/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/portal/api/announcements'
*/
const announcements835eef2b213fc99a5c81105c3782ddb9 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: announcements835eef2b213fc99a5c81105c3782ddb9.url(options),
    method: 'get',
})

announcements835eef2b213fc99a5c81105c3782ddb9.definition = {
    methods: ["get","head"],
    url: '/portal/api/announcements',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/portal/api/announcements'
*/
announcements835eef2b213fc99a5c81105c3782ddb9.url = (options?: RouteQueryOptions) => {
    return announcements835eef2b213fc99a5c81105c3782ddb9.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/portal/api/announcements'
*/
announcements835eef2b213fc99a5c81105c3782ddb9.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: announcements835eef2b213fc99a5c81105c3782ddb9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/portal/api/announcements'
*/
announcements835eef2b213fc99a5c81105c3782ddb9.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: announcements835eef2b213fc99a5c81105c3782ddb9.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/portal/api/announcements'
*/
const announcements835eef2b213fc99a5c81105c3782ddb9Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: announcements835eef2b213fc99a5c81105c3782ddb9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/portal/api/announcements'
*/
announcements835eef2b213fc99a5c81105c3782ddb9Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: announcements835eef2b213fc99a5c81105c3782ddb9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::announcements
* @see app/Http/Controllers/Api/PortalResourceController.php:24
* @route '/portal/api/announcements'
*/
announcements835eef2b213fc99a5c81105c3782ddb9Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: announcements835eef2b213fc99a5c81105c3782ddb9.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

announcements835eef2b213fc99a5c81105c3782ddb9.form = announcements835eef2b213fc99a5c81105c3782ddb9Form

export const announcements = {
    '/api/mobile/v1/portal/announcements': announcements3440881009a0bef12853f781a9951f41,
    '/portal/api/announcements': announcements835eef2b213fc99a5c81105c3782ddb9,
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
const surveys244e17340b332ff4fdf98e757fa8f65d = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: surveys244e17340b332ff4fdf98e757fa8f65d.url(options),
    method: 'get',
})

surveys244e17340b332ff4fdf98e757fa8f65d.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/surveys',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
surveys244e17340b332ff4fdf98e757fa8f65d.url = (options?: RouteQueryOptions) => {
    return surveys244e17340b332ff4fdf98e757fa8f65d.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
surveys244e17340b332ff4fdf98e757fa8f65d.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: surveys244e17340b332ff4fdf98e757fa8f65d.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
surveys244e17340b332ff4fdf98e757fa8f65d.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: surveys244e17340b332ff4fdf98e757fa8f65d.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
const surveys244e17340b332ff4fdf98e757fa8f65dForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: surveys244e17340b332ff4fdf98e757fa8f65d.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
surveys244e17340b332ff4fdf98e757fa8f65dForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: surveys244e17340b332ff4fdf98e757fa8f65d.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
surveys244e17340b332ff4fdf98e757fa8f65dForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: surveys244e17340b332ff4fdf98e757fa8f65d.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

surveys244e17340b332ff4fdf98e757fa8f65d.form = surveys244e17340b332ff4fdf98e757fa8f65dForm
/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/portal/api/surveys'
*/
const surveysb63f3f1bdc28b99b5d41b5826cb521f0 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: surveysb63f3f1bdc28b99b5d41b5826cb521f0.url(options),
    method: 'get',
})

surveysb63f3f1bdc28b99b5d41b5826cb521f0.definition = {
    methods: ["get","head"],
    url: '/portal/api/surveys',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/portal/api/surveys'
*/
surveysb63f3f1bdc28b99b5d41b5826cb521f0.url = (options?: RouteQueryOptions) => {
    return surveysb63f3f1bdc28b99b5d41b5826cb521f0.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/portal/api/surveys'
*/
surveysb63f3f1bdc28b99b5d41b5826cb521f0.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: surveysb63f3f1bdc28b99b5d41b5826cb521f0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/portal/api/surveys'
*/
surveysb63f3f1bdc28b99b5d41b5826cb521f0.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: surveysb63f3f1bdc28b99b5d41b5826cb521f0.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/portal/api/surveys'
*/
const surveysb63f3f1bdc28b99b5d41b5826cb521f0Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: surveysb63f3f1bdc28b99b5d41b5826cb521f0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/portal/api/surveys'
*/
surveysb63f3f1bdc28b99b5d41b5826cb521f0Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: surveysb63f3f1bdc28b99b5d41b5826cb521f0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::surveys
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/portal/api/surveys'
*/
surveysb63f3f1bdc28b99b5d41b5826cb521f0Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: surveysb63f3f1bdc28b99b5d41b5826cb521f0.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

surveysb63f3f1bdc28b99b5d41b5826cb521f0.form = surveysb63f3f1bdc28b99b5d41b5826cb521f0Form

export const surveys = {
    '/api/mobile/v1/portal/surveys': surveys244e17340b332ff4fdf98e757fa8f65d,
    '/portal/api/surveys': surveysb63f3f1bdc28b99b5d41b5826cb521f0,
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/api/mobile/v1/portal/surveys/{survey}/responses'
*/
const submitSurvey04331b10ff11467c5d9cd8117d409009 = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submitSurvey04331b10ff11467c5d9cd8117d409009.url(args, options),
    method: 'post',
})

submitSurvey04331b10ff11467c5d9cd8117d409009.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/surveys/{survey}/responses',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/api/mobile/v1/portal/surveys/{survey}/responses'
*/
submitSurvey04331b10ff11467c5d9cd8117d409009.url = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { survey: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { survey: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            survey: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        survey: typeof args.survey === 'object'
        ? args.survey.id
        : args.survey,
    }

    return submitSurvey04331b10ff11467c5d9cd8117d409009.definition.url
            .replace('{survey}', parsedArgs.survey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/api/mobile/v1/portal/surveys/{survey}/responses'
*/
submitSurvey04331b10ff11467c5d9cd8117d409009.post = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submitSurvey04331b10ff11467c5d9cd8117d409009.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/api/mobile/v1/portal/surveys/{survey}/responses'
*/
const submitSurvey04331b10ff11467c5d9cd8117d409009Form = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submitSurvey04331b10ff11467c5d9cd8117d409009.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/api/mobile/v1/portal/surveys/{survey}/responses'
*/
submitSurvey04331b10ff11467c5d9cd8117d409009Form.post = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submitSurvey04331b10ff11467c5d9cd8117d409009.url(args, options),
    method: 'post',
})

submitSurvey04331b10ff11467c5d9cd8117d409009.form = submitSurvey04331b10ff11467c5d9cd8117d409009Form
/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/portal/api/surveys/{survey}/responses'
*/
const submitSurvey0d67a3edb6d60a1c16e202fbee1e117e = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.url(args, options),
    method: 'post',
})

submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.definition = {
    methods: ["post"],
    url: '/portal/api/surveys/{survey}/responses',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/portal/api/surveys/{survey}/responses'
*/
submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.url = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { survey: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { survey: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            survey: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        survey: typeof args.survey === 'object'
        ? args.survey.id
        : args.survey,
    }

    return submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.definition.url
            .replace('{survey}', parsedArgs.survey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/portal/api/surveys/{survey}/responses'
*/
submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.post = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/portal/api/surveys/{survey}/responses'
*/
const submitSurvey0d67a3edb6d60a1c16e202fbee1e117eForm = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::submitSurvey
* @see app/Http/Controllers/Api/PortalResourceController.php:124
* @route '/portal/api/surveys/{survey}/responses'
*/
submitSurvey0d67a3edb6d60a1c16e202fbee1e117eForm.post = (args: { survey: number | { id: number } } | [survey: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.url(args, options),
    method: 'post',
})

submitSurvey0d67a3edb6d60a1c16e202fbee1e117e.form = submitSurvey0d67a3edb6d60a1c16e202fbee1e117eForm

export const submitSurvey = {
    '/api/mobile/v1/portal/surveys/{survey}/responses': submitSurvey04331b10ff11467c5d9cd8117d409009,
    '/portal/api/surveys/{survey}/responses': submitSurvey0d67a3edb6d60a1c16e202fbee1e117e,
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/api/mobile/v1/portal/assets'
*/
const assetsd68303cf893cee101c59eb8cd0fb9a9a = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: assetsd68303cf893cee101c59eb8cd0fb9a9a.url(options),
    method: 'get',
})

assetsd68303cf893cee101c59eb8cd0fb9a9a.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/assets',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/api/mobile/v1/portal/assets'
*/
assetsd68303cf893cee101c59eb8cd0fb9a9a.url = (options?: RouteQueryOptions) => {
    return assetsd68303cf893cee101c59eb8cd0fb9a9a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/api/mobile/v1/portal/assets'
*/
assetsd68303cf893cee101c59eb8cd0fb9a9a.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: assetsd68303cf893cee101c59eb8cd0fb9a9a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/api/mobile/v1/portal/assets'
*/
assetsd68303cf893cee101c59eb8cd0fb9a9a.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: assetsd68303cf893cee101c59eb8cd0fb9a9a.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/api/mobile/v1/portal/assets'
*/
const assetsd68303cf893cee101c59eb8cd0fb9a9aForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: assetsd68303cf893cee101c59eb8cd0fb9a9a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/api/mobile/v1/portal/assets'
*/
assetsd68303cf893cee101c59eb8cd0fb9a9aForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: assetsd68303cf893cee101c59eb8cd0fb9a9a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/api/mobile/v1/portal/assets'
*/
assetsd68303cf893cee101c59eb8cd0fb9a9aForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: assetsd68303cf893cee101c59eb8cd0fb9a9a.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

assetsd68303cf893cee101c59eb8cd0fb9a9a.form = assetsd68303cf893cee101c59eb8cd0fb9a9aForm
/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/portal/api/assets'
*/
const assetsd15b27ca33784fff9a0b1a8a0aa51434 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: assetsd15b27ca33784fff9a0b1a8a0aa51434.url(options),
    method: 'get',
})

assetsd15b27ca33784fff9a0b1a8a0aa51434.definition = {
    methods: ["get","head"],
    url: '/portal/api/assets',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/portal/api/assets'
*/
assetsd15b27ca33784fff9a0b1a8a0aa51434.url = (options?: RouteQueryOptions) => {
    return assetsd15b27ca33784fff9a0b1a8a0aa51434.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/portal/api/assets'
*/
assetsd15b27ca33784fff9a0b1a8a0aa51434.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: assetsd15b27ca33784fff9a0b1a8a0aa51434.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/portal/api/assets'
*/
assetsd15b27ca33784fff9a0b1a8a0aa51434.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: assetsd15b27ca33784fff9a0b1a8a0aa51434.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/portal/api/assets'
*/
const assetsd15b27ca33784fff9a0b1a8a0aa51434Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: assetsd15b27ca33784fff9a0b1a8a0aa51434.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/portal/api/assets'
*/
assetsd15b27ca33784fff9a0b1a8a0aa51434Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: assetsd15b27ca33784fff9a0b1a8a0aa51434.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::assets
* @see app/Http/Controllers/Api/PortalResourceController.php:173
* @route '/portal/api/assets'
*/
assetsd15b27ca33784fff9a0b1a8a0aa51434Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: assetsd15b27ca33784fff9a0b1a8a0aa51434.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

assetsd15b27ca33784fff9a0b1a8a0aa51434.form = assetsd15b27ca33784fff9a0b1a8a0aa51434Form

export const assets = {
    '/api/mobile/v1/portal/assets': assetsd68303cf893cee101c59eb8cd0fb9a9a,
    '/portal/api/assets': assetsd15b27ca33784fff9a0b1a8a0aa51434,
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
const reprimandsd90307db957b372990bd398d520c51ca = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reprimandsd90307db957b372990bd398d520c51ca.url(options),
    method: 'get',
})

reprimandsd90307db957b372990bd398d520c51ca.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reprimands',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
reprimandsd90307db957b372990bd398d520c51ca.url = (options?: RouteQueryOptions) => {
    return reprimandsd90307db957b372990bd398d520c51ca.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
reprimandsd90307db957b372990bd398d520c51ca.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reprimandsd90307db957b372990bd398d520c51ca.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
reprimandsd90307db957b372990bd398d520c51ca.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: reprimandsd90307db957b372990bd398d520c51ca.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
const reprimandsd90307db957b372990bd398d520c51caForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reprimandsd90307db957b372990bd398d520c51ca.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
reprimandsd90307db957b372990bd398d520c51caForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reprimandsd90307db957b372990bd398d520c51ca.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
reprimandsd90307db957b372990bd398d520c51caForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reprimandsd90307db957b372990bd398d520c51ca.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

reprimandsd90307db957b372990bd398d520c51ca.form = reprimandsd90307db957b372990bd398d520c51caForm
/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/portal/api/reprimands'
*/
const reprimands0ceaa0b33d7fd7391d4146515115b51c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reprimands0ceaa0b33d7fd7391d4146515115b51c.url(options),
    method: 'get',
})

reprimands0ceaa0b33d7fd7391d4146515115b51c.definition = {
    methods: ["get","head"],
    url: '/portal/api/reprimands',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/portal/api/reprimands'
*/
reprimands0ceaa0b33d7fd7391d4146515115b51c.url = (options?: RouteQueryOptions) => {
    return reprimands0ceaa0b33d7fd7391d4146515115b51c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/portal/api/reprimands'
*/
reprimands0ceaa0b33d7fd7391d4146515115b51c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reprimands0ceaa0b33d7fd7391d4146515115b51c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/portal/api/reprimands'
*/
reprimands0ceaa0b33d7fd7391d4146515115b51c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: reprimands0ceaa0b33d7fd7391d4146515115b51c.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/portal/api/reprimands'
*/
const reprimands0ceaa0b33d7fd7391d4146515115b51cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reprimands0ceaa0b33d7fd7391d4146515115b51c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/portal/api/reprimands'
*/
reprimands0ceaa0b33d7fd7391d4146515115b51cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reprimands0ceaa0b33d7fd7391d4146515115b51c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::reprimands
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/portal/api/reprimands'
*/
reprimands0ceaa0b33d7fd7391d4146515115b51cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reprimands0ceaa0b33d7fd7391d4146515115b51c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

reprimands0ceaa0b33d7fd7391d4146515115b51c.form = reprimands0ceaa0b33d7fd7391d4146515115b51cForm

export const reprimands = {
    '/api/mobile/v1/portal/reprimands': reprimandsd90307db957b372990bd398d520c51ca,
    '/portal/api/reprimands': reprimands0ceaa0b33d7fd7391d4146515115b51c,
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
const downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.url(args, options),
    method: 'get',
})

downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.url = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reprimand: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { reprimand: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            reprimand: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reprimand: typeof args.reprimand === 'object'
        ? args.reprimand.id
        : args.reprimand,
    }

    return downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.definition.url
            .replace('{reprimand}', parsedArgs.reprimand.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.get = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.head = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
const downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fcaForm = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fcaForm.get = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fcaForm.head = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca.form = downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fcaForm
/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/portal/api/reprimands/{reprimand}/letter-download'
*/
const downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01 = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.url(args, options),
    method: 'get',
})

downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.definition = {
    methods: ["get","head"],
    url: '/portal/api/reprimands/{reprimand}/letter-download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/portal/api/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.url = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reprimand: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { reprimand: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            reprimand: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reprimand: typeof args.reprimand === 'object'
        ? args.reprimand.id
        : args.reprimand,
    }

    return downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.definition.url
            .replace('{reprimand}', parsedArgs.reprimand.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/portal/api/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.get = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/portal/api/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.head = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/portal/api/reprimands/{reprimand}/letter-download'
*/
const downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01Form = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/portal/api/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01Form.get = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::downloadReprimandLetter
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/portal/api/reprimands/{reprimand}/letter-download'
*/
downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01Form.head = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01.form = downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01Form

export const downloadReprimandLetter = {
    '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download': downloadReprimandLetter77b51b3605b3e6e50eb78168a0d94fca,
    '/portal/api/reprimands/{reprimand}/letter-download': downloadReprimandLetter481529086cf42a5c32bb2732b4f65a01,
}

const PortalResourceController = { announcements, surveys, submitSurvey, assets, reprimands, downloadReprimandLetter }

export default PortalResourceController