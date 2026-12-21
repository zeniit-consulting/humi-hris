import travelBenefits from './travel-benefits'
import compliance from './compliance'
import attendance from './attendance'
import leave from './leave'
import overtime from './overtime'
import payroll from './payroll'
import users from './users'
import whatsapp from './whatsapp'
import pushNotification from './push-notification'

const settings = {
    travelBenefits: Object.assign(travelBenefits, travelBenefits),
    compliance: Object.assign(compliance, compliance),
    attendance: Object.assign(attendance, attendance),
    leave: Object.assign(leave, leave),
    overtime: Object.assign(overtime, overtime),
    payroll: Object.assign(payroll, payroll),
    users: Object.assign(users, users),
    whatsapp: Object.assign(whatsapp, whatsapp),
    pushNotification: Object.assign(pushNotification, pushNotification),
}

export default settings