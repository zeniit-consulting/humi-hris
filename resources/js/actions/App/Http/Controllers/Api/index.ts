import PakasirWebhookController from './PakasirWebhookController'
import SumopodWebhookController from './SumopodWebhookController'
import TelegramWebhookController from './TelegramWebhookController'
import PublicCareerController from './PublicCareerController'
import ThirdParty from './ThirdParty'
import Mobile from './Mobile'
import PortalQuotaEarlyLeaveController from './PortalQuotaEarlyLeaveController'
import PortalExitChecklistController from './PortalExitChecklistController'
import PortalReimbursementController from './PortalReimbursementController'
import PortalPushDeviceController from './PortalPushDeviceController'
import PortalResourceController from './PortalResourceController'
import PortalApprovalController from './PortalApprovalController'
import PortalPerformanceController from './PortalPerformanceController'
import PortalClientVisitController from './PortalClientVisitController'
import PushSubscriptionController from './PushSubscriptionController'

const Api = {
    PakasirWebhookController: Object.assign(PakasirWebhookController, PakasirWebhookController),
    SumopodWebhookController: Object.assign(SumopodWebhookController, SumopodWebhookController),
    TelegramWebhookController: Object.assign(TelegramWebhookController, TelegramWebhookController),
    PublicCareerController: Object.assign(PublicCareerController, PublicCareerController),
    ThirdParty: Object.assign(ThirdParty, ThirdParty),
    Mobile: Object.assign(Mobile, Mobile),
    PortalQuotaEarlyLeaveController: Object.assign(PortalQuotaEarlyLeaveController, PortalQuotaEarlyLeaveController),
    PortalExitChecklistController: Object.assign(PortalExitChecklistController, PortalExitChecklistController),
    PortalReimbursementController: Object.assign(PortalReimbursementController, PortalReimbursementController),
    PortalPushDeviceController: Object.assign(PortalPushDeviceController, PortalPushDeviceController),
    PortalResourceController: Object.assign(PortalResourceController, PortalResourceController),
    PortalApprovalController: Object.assign(PortalApprovalController, PortalApprovalController),
    PortalPerformanceController: Object.assign(PortalPerformanceController, PortalPerformanceController),
    PortalClientVisitController: Object.assign(PortalClientVisitController, PortalClientVisitController),
    PushSubscriptionController: Object.assign(PushSubscriptionController, PushSubscriptionController),
}

export default Api