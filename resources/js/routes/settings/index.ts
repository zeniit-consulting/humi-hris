import attendance from './attendance'
import overtime from './overtime'
import payroll from './payroll'
import users from './users'
import whatsapp from './whatsapp'

const settings = {
    attendance: Object.assign(attendance, attendance),
    overtime: Object.assign(overtime, overtime),
    payroll: Object.assign(payroll, payroll),
    users: Object.assign(users, users),
    whatsapp: Object.assign(whatsapp, whatsapp),
}

export default settings