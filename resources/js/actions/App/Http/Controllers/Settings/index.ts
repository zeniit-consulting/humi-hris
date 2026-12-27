import TravelBenefitSettingController from './TravelBenefitSettingController'
import ComplianceSettingController from './ComplianceSettingController'
import ApiKeySettingController from './ApiKeySettingController'
import ProfileController from './ProfileController'
import CompanySettingController from './CompanySettingController'
import AttendanceSettingController from './AttendanceSettingController'
import LeaveSettingController from './LeaveSettingController'
import PayrollSettingController from './PayrollSettingController'
import SubUserController from './SubUserController'
import WhatsappTestController from './WhatsappTestController'
import PushNotificationTestController from './PushNotificationTestController'
import PasswordController from './PasswordController'
import TwoFactorAuthenticationController from './TwoFactorAuthenticationController'

const Settings = {
    TravelBenefitSettingController: Object.assign(TravelBenefitSettingController, TravelBenefitSettingController),
    ComplianceSettingController: Object.assign(ComplianceSettingController, ComplianceSettingController),
    ApiKeySettingController: Object.assign(ApiKeySettingController, ApiKeySettingController),
    ProfileController: Object.assign(ProfileController, ProfileController),
    CompanySettingController: Object.assign(CompanySettingController, CompanySettingController),
    AttendanceSettingController: Object.assign(AttendanceSettingController, AttendanceSettingController),
    LeaveSettingController: Object.assign(LeaveSettingController, LeaveSettingController),
    PayrollSettingController: Object.assign(PayrollSettingController, PayrollSettingController),
    SubUserController: Object.assign(SubUserController, SubUserController),
    WhatsappTestController: Object.assign(WhatsappTestController, WhatsappTestController),
    PushNotificationTestController: Object.assign(PushNotificationTestController, PushNotificationTestController),
    PasswordController: Object.assign(PasswordController, PasswordController),
    TwoFactorAuthenticationController: Object.assign(TwoFactorAuthenticationController, TwoFactorAuthenticationController),
}

export default Settings