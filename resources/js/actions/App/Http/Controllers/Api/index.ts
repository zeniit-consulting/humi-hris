import MidtransWebhookController from './MidtransWebhookController'
import SumopodWebhookController from './SumopodWebhookController'
import TelegramWebhookController from './TelegramWebhookController'
import PublicCareerController from './PublicCareerController'
import ThirdParty from './ThirdParty'
import Mobile from './Mobile'
import PortalQuotaEarlyLeaveController from './PortalQuotaEarlyLeaveController'
import PortalPushDeviceController from './PortalPushDeviceController'
import PortalReimbursementController from './PortalReimbursementController'
import PortalResourceController from './PortalResourceController'
import PortalApprovalController from './PortalApprovalController'
import PortalPerformanceController from './PortalPerformanceController'
import PortalClientVisitController from './PortalClientVisitController'
import PortalExitChecklistController from './PortalExitChecklistController'
import PortalActivityLogController from './PortalActivityLogController'
import PushSubscriptionController from './PushSubscriptionController'

const Api = {
    MidtransWebhookController: Object.assign(MidtransWebhookController, MidtransWebhookController),
    SumopodWebhookController: Object.assign(SumopodWebhookController, SumopodWebhookController),
    TelegramWebhookController: Object.assign(TelegramWebhookController, TelegramWebhookController),
    PublicCareerController: Object.assign(PublicCareerController, PublicCareerController),
    ThirdParty: Object.assign(ThirdParty, ThirdParty),
    Mobile: Object.assign(Mobile, Mobile),
    PortalQuotaEarlyLeaveController: Object.assign(PortalQuotaEarlyLeaveController, PortalQuotaEarlyLeaveController),
    PortalPushDeviceController: Object.assign(PortalPushDeviceController, PortalPushDeviceController),
    PortalReimbursementController: Object.assign(PortalReimbursementController, PortalReimbursementController),
    PortalResourceController: Object.assign(PortalResourceController, PortalResourceController),
    PortalApprovalController: Object.assign(PortalApprovalController, PortalApprovalController),
    PortalPerformanceController: Object.assign(PortalPerformanceController, PortalPerformanceController),
    PortalClientVisitController: Object.assign(PortalClientVisitController, PortalClientVisitController),
    PortalExitChecklistController: Object.assign(PortalExitChecklistController, PortalExitChecklistController),
    PortalActivityLogController: Object.assign(PortalActivityLogController, PortalActivityLogController),
    PushSubscriptionController: Object.assign(PushSubscriptionController, PushSubscriptionController),
}

export default Api