import SubscriberManagementController from './SubscriberManagementController'
import ErrorAuditLogController from './ErrorAuditLogController'

const Admin = {
    SubscriberManagementController: Object.assign(SubscriberManagementController, SubscriberManagementController),
    ErrorAuditLogController: Object.assign(ErrorAuditLogController, ErrorAuditLogController),
}

export default Admin