import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/api/mobile/v1/attendances'
*/
const indexea63611911431f088741f3964f160d76 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexea63611911431f088741f3964f160d76.url(options),
    method: 'get',
})

indexea63611911431f088741f3964f160d76.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/attendances',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/api/mobile/v1/attendances'
*/
indexea63611911431f088741f3964f160d76.url = (options?: RouteQueryOptions) => {
    return indexea63611911431f088741f3964f160d76.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/api/mobile/v1/attendances'
*/
indexea63611911431f088741f3964f160d76.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexea63611911431f088741f3964f160d76.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/api/mobile/v1/attendances'
*/
indexea63611911431f088741f3964f160d76.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexea63611911431f088741f3964f160d76.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/api/mobile/v1/attendances'
*/
const indexea63611911431f088741f3964f160d76Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexea63611911431f088741f3964f160d76.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/api/mobile/v1/attendances'
*/
indexea63611911431f088741f3964f160d76Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexea63611911431f088741f3964f160d76.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/api/mobile/v1/attendances'
*/
indexea63611911431f088741f3964f160d76Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexea63611911431f088741f3964f160d76.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexea63611911431f088741f3964f160d76.form = indexea63611911431f088741f3964f160d76Form
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/portal/api/attendances'
*/
const indexbe11efe96fd46ed625db2e1257c96810 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexbe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'get',
})

indexbe11efe96fd46ed625db2e1257c96810.definition = {
    methods: ["get","head"],
    url: '/portal/api/attendances',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/portal/api/attendances'
*/
indexbe11efe96fd46ed625db2e1257c96810.url = (options?: RouteQueryOptions) => {
    return indexbe11efe96fd46ed625db2e1257c96810.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/portal/api/attendances'
*/
indexbe11efe96fd46ed625db2e1257c96810.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexbe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/portal/api/attendances'
*/
indexbe11efe96fd46ed625db2e1257c96810.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexbe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/portal/api/attendances'
*/
const indexbe11efe96fd46ed625db2e1257c96810Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexbe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/portal/api/attendances'
*/
indexbe11efe96fd46ed625db2e1257c96810Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexbe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::index
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:32
* @route '/portal/api/attendances'
*/
indexbe11efe96fd46ed625db2e1257c96810Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexbe11efe96fd46ed625db2e1257c96810.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexbe11efe96fd46ed625db2e1257c96810.form = indexbe11efe96fd46ed625db2e1257c96810Form

export const index = {
    '/api/mobile/v1/attendances': indexea63611911431f088741f3964f160d76,
    '/portal/api/attendances': indexbe11efe96fd46ed625db2e1257c96810,
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:108
* @route '/api/mobile/v1/portal/attendance-policy'
*/
export const attendancePolicy = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attendancePolicy.url(options),
    method: 'get',
})

attendancePolicy.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/attendance-policy',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:108
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicy.url = (options?: RouteQueryOptions) => {
    return attendancePolicy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:108
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicy.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attendancePolicy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:108
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicy.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: attendancePolicy.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:108
* @route '/api/mobile/v1/portal/attendance-policy'
*/
const attendancePolicyForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attendancePolicy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:108
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicyForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attendancePolicy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:108
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicyForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attendancePolicy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

attendancePolicy.form = attendancePolicyForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::checkLocation
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:143
* @route '/api/mobile/v1/portal/attendance-location/check'
*/
export const checkLocation = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkLocation.url(options),
    method: 'post',
})

checkLocation.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/attendance-location/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::checkLocation
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:143
* @route '/api/mobile/v1/portal/attendance-location/check'
*/
checkLocation.url = (options?: RouteQueryOptions) => {
    return checkLocation.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::checkLocation
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:143
* @route '/api/mobile/v1/portal/attendance-location/check'
*/
checkLocation.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkLocation.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::checkLocation
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:143
* @route '/api/mobile/v1/portal/attendance-location/check'
*/
const checkLocationForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkLocation.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::checkLocation
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:143
* @route '/api/mobile/v1/portal/attendance-location/check'
*/
checkLocationForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkLocation.url(options),
    method: 'post',
})

checkLocation.form = checkLocationForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/api/mobile/v1/attendances/liveness-challenge'
*/
const issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.url(options),
    method: 'post',
})

issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/attendances/liveness-challenge',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/api/mobile/v1/attendances/liveness-challenge'
*/
issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.url = (options?: RouteQueryOptions) => {
    return issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/api/mobile/v1/attendances/liveness-challenge'
*/
issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/api/mobile/v1/attendances/liveness-challenge'
*/
const issueLivenessChallengefd043244ea64ffe113036c919c1e2c1fForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/api/mobile/v1/attendances/liveness-challenge'
*/
issueLivenessChallengefd043244ea64ffe113036c919c1e2c1fForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.url(options),
    method: 'post',
})

issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f.form = issueLivenessChallengefd043244ea64ffe113036c919c1e2c1fForm
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/portal/api/attendances/liveness-challenge'
*/
const issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.url(options),
    method: 'post',
})

issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.definition = {
    methods: ["post"],
    url: '/portal/api/attendances/liveness-challenge',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/portal/api/attendances/liveness-challenge'
*/
issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.url = (options?: RouteQueryOptions) => {
    return issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/portal/api/attendances/liveness-challenge'
*/
issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/portal/api/attendances/liveness-challenge'
*/
const issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0fForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::issueLivenessChallenge
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:120
* @route '/portal/api/attendances/liveness-challenge'
*/
issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0fForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.url(options),
    method: 'post',
})

issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f.form = issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0fForm

export const issueLivenessChallenge = {
    '/api/mobile/v1/attendances/liveness-challenge': issueLivenessChallengefd043244ea64ffe113036c919c1e2c1f,
    '/portal/api/attendances/liveness-challenge': issueLivenessChallengec032e1b0cd1b9cc42c7a39d4d35a0f0f,
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/api/mobile/v1/attendances'
*/
const storeea63611911431f088741f3964f160d76 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeea63611911431f088741f3964f160d76.url(options),
    method: 'post',
})

storeea63611911431f088741f3964f160d76.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/attendances',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/api/mobile/v1/attendances'
*/
storeea63611911431f088741f3964f160d76.url = (options?: RouteQueryOptions) => {
    return storeea63611911431f088741f3964f160d76.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/api/mobile/v1/attendances'
*/
storeea63611911431f088741f3964f160d76.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeea63611911431f088741f3964f160d76.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/api/mobile/v1/attendances'
*/
const storeea63611911431f088741f3964f160d76Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeea63611911431f088741f3964f160d76.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/api/mobile/v1/attendances'
*/
storeea63611911431f088741f3964f160d76Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeea63611911431f088741f3964f160d76.url(options),
    method: 'post',
})

storeea63611911431f088741f3964f160d76.form = storeea63611911431f088741f3964f160d76Form
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/portal/api/attendances'
*/
const storebe11efe96fd46ed625db2e1257c96810 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storebe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'post',
})

storebe11efe96fd46ed625db2e1257c96810.definition = {
    methods: ["post"],
    url: '/portal/api/attendances',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/portal/api/attendances'
*/
storebe11efe96fd46ed625db2e1257c96810.url = (options?: RouteQueryOptions) => {
    return storebe11efe96fd46ed625db2e1257c96810.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/portal/api/attendances'
*/
storebe11efe96fd46ed625db2e1257c96810.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storebe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/portal/api/attendances'
*/
const storebe11efe96fd46ed625db2e1257c96810Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storebe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::store
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:201
* @route '/portal/api/attendances'
*/
storebe11efe96fd46ed625db2e1257c96810Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storebe11efe96fd46ed625db2e1257c96810.url(options),
    method: 'post',
})

storebe11efe96fd46ed625db2e1257c96810.form = storebe11efe96fd46ed625db2e1257c96810Form

export const store = {
    '/api/mobile/v1/attendances': storeea63611911431f088741f3964f160d76,
    '/portal/api/attendances': storebe11efe96fd46ed625db2e1257c96810,
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-start'
*/
const breakStart8a83ec7ddcde90f328ef70356ca5bc0a = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakStart8a83ec7ddcde90f328ef70356ca5bc0a.url(args, options),
    method: 'post',
})

breakStart8a83ec7ddcde90f328ef70356ca5bc0a.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/attendances/{employeeAttendance}/break-start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-start'
*/
breakStart8a83ec7ddcde90f328ef70356ca5bc0a.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return breakStart8a83ec7ddcde90f328ef70356ca5bc0a.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-start'
*/
breakStart8a83ec7ddcde90f328ef70356ca5bc0a.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakStart8a83ec7ddcde90f328ef70356ca5bc0a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-start'
*/
const breakStart8a83ec7ddcde90f328ef70356ca5bc0aForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakStart8a83ec7ddcde90f328ef70356ca5bc0a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-start'
*/
breakStart8a83ec7ddcde90f328ef70356ca5bc0aForm.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakStart8a83ec7ddcde90f328ef70356ca5bc0a.url(args, options),
    method: 'post',
})

breakStart8a83ec7ddcde90f328ef70356ca5bc0a.form = breakStart8a83ec7ddcde90f328ef70356ca5bc0aForm
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/portal/api/attendances/{employeeAttendance}/break-start'
*/
const breakStart32f0587208f2e3333340d10c824ebe8a = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakStart32f0587208f2e3333340d10c824ebe8a.url(args, options),
    method: 'post',
})

breakStart32f0587208f2e3333340d10c824ebe8a.definition = {
    methods: ["post"],
    url: '/portal/api/attendances/{employeeAttendance}/break-start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/portal/api/attendances/{employeeAttendance}/break-start'
*/
breakStart32f0587208f2e3333340d10c824ebe8a.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return breakStart32f0587208f2e3333340d10c824ebe8a.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/portal/api/attendances/{employeeAttendance}/break-start'
*/
breakStart32f0587208f2e3333340d10c824ebe8a.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakStart32f0587208f2e3333340d10c824ebe8a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/portal/api/attendances/{employeeAttendance}/break-start'
*/
const breakStart32f0587208f2e3333340d10c824ebe8aForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakStart32f0587208f2e3333340d10c824ebe8a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakStart
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:440
* @route '/portal/api/attendances/{employeeAttendance}/break-start'
*/
breakStart32f0587208f2e3333340d10c824ebe8aForm.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakStart32f0587208f2e3333340d10c824ebe8a.url(args, options),
    method: 'post',
})

breakStart32f0587208f2e3333340d10c824ebe8a.form = breakStart32f0587208f2e3333340d10c824ebe8aForm

export const breakStart = {
    '/api/mobile/v1/attendances/{employeeAttendance}/break-start': breakStart8a83ec7ddcde90f328ef70356ca5bc0a,
    '/portal/api/attendances/{employeeAttendance}/break-start': breakStart32f0587208f2e3333340d10c824ebe8a,
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-end'
*/
const breakEnd608c3c9cd393533fdd1dd9254bbe31bd = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakEnd608c3c9cd393533fdd1dd9254bbe31bd.url(args, options),
    method: 'post',
})

breakEnd608c3c9cd393533fdd1dd9254bbe31bd.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/attendances/{employeeAttendance}/break-end',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-end'
*/
breakEnd608c3c9cd393533fdd1dd9254bbe31bd.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return breakEnd608c3c9cd393533fdd1dd9254bbe31bd.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-end'
*/
breakEnd608c3c9cd393533fdd1dd9254bbe31bd.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakEnd608c3c9cd393533fdd1dd9254bbe31bd.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-end'
*/
const breakEnd608c3c9cd393533fdd1dd9254bbe31bdForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakEnd608c3c9cd393533fdd1dd9254bbe31bd.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/api/mobile/v1/attendances/{employeeAttendance}/break-end'
*/
breakEnd608c3c9cd393533fdd1dd9254bbe31bdForm.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakEnd608c3c9cd393533fdd1dd9254bbe31bd.url(args, options),
    method: 'post',
})

breakEnd608c3c9cd393533fdd1dd9254bbe31bd.form = breakEnd608c3c9cd393533fdd1dd9254bbe31bdForm
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/portal/api/attendances/{employeeAttendance}/break-end'
*/
const breakEnd51715d0a2671e6187fdf2835efd304cc = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakEnd51715d0a2671e6187fdf2835efd304cc.url(args, options),
    method: 'post',
})

breakEnd51715d0a2671e6187fdf2835efd304cc.definition = {
    methods: ["post"],
    url: '/portal/api/attendances/{employeeAttendance}/break-end',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/portal/api/attendances/{employeeAttendance}/break-end'
*/
breakEnd51715d0a2671e6187fdf2835efd304cc.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return breakEnd51715d0a2671e6187fdf2835efd304cc.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/portal/api/attendances/{employeeAttendance}/break-end'
*/
breakEnd51715d0a2671e6187fdf2835efd304cc.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: breakEnd51715d0a2671e6187fdf2835efd304cc.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/portal/api/attendances/{employeeAttendance}/break-end'
*/
const breakEnd51715d0a2671e6187fdf2835efd304ccForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakEnd51715d0a2671e6187fdf2835efd304cc.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::breakEnd
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:445
* @route '/portal/api/attendances/{employeeAttendance}/break-end'
*/
breakEnd51715d0a2671e6187fdf2835efd304ccForm.post = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: breakEnd51715d0a2671e6187fdf2835efd304cc.url(args, options),
    method: 'post',
})

breakEnd51715d0a2671e6187fdf2835efd304cc.form = breakEnd51715d0a2671e6187fdf2835efd304ccForm

export const breakEnd = {
    '/api/mobile/v1/attendances/{employeeAttendance}/break-end': breakEnd608c3c9cd393533fdd1dd9254bbe31bd,
    '/portal/api/attendances/{employeeAttendance}/break-end': breakEnd51715d0a2671e6187fdf2835efd304cc,
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
const update6847ebaffc100b9132c30c491935b11e = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update6847ebaffc100b9132c30c491935b11e.url(args, options),
    method: 'put',
})

update6847ebaffc100b9132c30c491935b11e.definition = {
    methods: ["put"],
    url: '/api/mobile/v1/attendances/{employeeAttendance}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
update6847ebaffc100b9132c30c491935b11e.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return update6847ebaffc100b9132c30c491935b11e.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
update6847ebaffc100b9132c30c491935b11e.put = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update6847ebaffc100b9132c30c491935b11e.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
const update6847ebaffc100b9132c30c491935b11eForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update6847ebaffc100b9132c30c491935b11e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
update6847ebaffc100b9132c30c491935b11eForm.put = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update6847ebaffc100b9132c30c491935b11e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update6847ebaffc100b9132c30c491935b11e.form = update6847ebaffc100b9132c30c491935b11eForm
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/portal/api/attendances/{employeeAttendance}'
*/
const update769c0a171c4e53a258dea5bb54a48795 = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update769c0a171c4e53a258dea5bb54a48795.url(args, options),
    method: 'put',
})

update769c0a171c4e53a258dea5bb54a48795.definition = {
    methods: ["put"],
    url: '/portal/api/attendances/{employeeAttendance}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/portal/api/attendances/{employeeAttendance}'
*/
update769c0a171c4e53a258dea5bb54a48795.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return update769c0a171c4e53a258dea5bb54a48795.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/portal/api/attendances/{employeeAttendance}'
*/
update769c0a171c4e53a258dea5bb54a48795.put = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update769c0a171c4e53a258dea5bb54a48795.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/portal/api/attendances/{employeeAttendance}'
*/
const update769c0a171c4e53a258dea5bb54a48795Form = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update769c0a171c4e53a258dea5bb54a48795.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::update
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:317
* @route '/portal/api/attendances/{employeeAttendance}'
*/
update769c0a171c4e53a258dea5bb54a48795Form.put = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update769c0a171c4e53a258dea5bb54a48795.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update769c0a171c4e53a258dea5bb54a48795.form = update769c0a171c4e53a258dea5bb54a48795Form

export const update = {
    '/api/mobile/v1/attendances/{employeeAttendance}': update6847ebaffc100b9132c30c491935b11e,
    '/portal/api/attendances/{employeeAttendance}': update769c0a171c4e53a258dea5bb54a48795,
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
const destroy6847ebaffc100b9132c30c491935b11e = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy6847ebaffc100b9132c30c491935b11e.url(args, options),
    method: 'delete',
})

destroy6847ebaffc100b9132c30c491935b11e.definition = {
    methods: ["delete"],
    url: '/api/mobile/v1/attendances/{employeeAttendance}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
destroy6847ebaffc100b9132c30c491935b11e.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return destroy6847ebaffc100b9132c30c491935b11e.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
destroy6847ebaffc100b9132c30c491935b11e.delete = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy6847ebaffc100b9132c30c491935b11e.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
const destroy6847ebaffc100b9132c30c491935b11eForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy6847ebaffc100b9132c30c491935b11e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/api/mobile/v1/attendances/{employeeAttendance}'
*/
destroy6847ebaffc100b9132c30c491935b11eForm.delete = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy6847ebaffc100b9132c30c491935b11e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy6847ebaffc100b9132c30c491935b11e.form = destroy6847ebaffc100b9132c30c491935b11eForm
/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/portal/api/attendances/{employeeAttendance}'
*/
const destroy769c0a171c4e53a258dea5bb54a48795 = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy769c0a171c4e53a258dea5bb54a48795.url(args, options),
    method: 'delete',
})

destroy769c0a171c4e53a258dea5bb54a48795.definition = {
    methods: ["delete"],
    url: '/portal/api/attendances/{employeeAttendance}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/portal/api/attendances/{employeeAttendance}'
*/
destroy769c0a171c4e53a258dea5bb54a48795.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return destroy769c0a171c4e53a258dea5bb54a48795.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/portal/api/attendances/{employeeAttendance}'
*/
destroy769c0a171c4e53a258dea5bb54a48795.delete = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy769c0a171c4e53a258dea5bb54a48795.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/portal/api/attendances/{employeeAttendance}'
*/
const destroy769c0a171c4e53a258dea5bb54a48795Form = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy769c0a171c4e53a258dea5bb54a48795.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::destroy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:429
* @route '/portal/api/attendances/{employeeAttendance}'
*/
destroy769c0a171c4e53a258dea5bb54a48795Form.delete = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy769c0a171c4e53a258dea5bb54a48795.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy769c0a171c4e53a258dea5bb54a48795.form = destroy769c0a171c4e53a258dea5bb54a48795Form

export const destroy = {
    '/api/mobile/v1/attendances/{employeeAttendance}': destroy6847ebaffc100b9132c30c491935b11e,
    '/portal/api/attendances/{employeeAttendance}': destroy769c0a171c4e53a258dea5bb54a48795,
}

const AttendanceController = { index, attendancePolicy, checkLocation, issueLivenessChallenge, store, breakStart, breakEnd, update, destroy }

export default AttendanceController