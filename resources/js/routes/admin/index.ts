import subscribers from './subscribers'
import invoices from './invoices'
import auditLogs from './audit-logs'
import logAudit from './log-audit'

const admin = {
    subscribers: Object.assign(subscribers, subscribers),
    invoices: Object.assign(invoices, invoices),
    auditLogs: Object.assign(auditLogs, auditLogs),
    logAudit: Object.assign(logAudit, logAudit),
}

export default admin