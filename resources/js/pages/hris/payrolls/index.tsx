import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Ban,
    CalendarDays,
    Calculator,
    AlertTriangle,
    ArrowUpDown,
    ArrowUp,
    ArrowDown,
    ArrowUpRight,
    ArrowRight,
    Check,
    CheckCircle2,
    ChevronDown,
    Download,
    Filter,
    FileText,
    Info,
    Lock,
    Mail,
    Unlock,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Send,
    Sparkles,
    Trash2,
    UserPlus,
    Users,
    X,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { ExcelImportDialog } from '@/components/excel-import-dialog';
import { LockedFeatureBanner } from '@/components/locked-feature-banner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { MonthYearPicker } from '@/components/ui/month-year-picker';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import {
    formatThousandDigits,
    normalizeDigitInput,
} from '@/lib/currency-input';
import { describeCutoffDay, getPeriodDateRange } from '@/lib/payroll-cutoff';
import {
    filterPayrollEmployees,
    selectablePayrollEmployeeIds,
} from '@/lib/payroll-employee-selection';
import type {
    PayrollEmployeeFilters,
    PayrollEmployeeStatus,
} from '@/lib/payroll-employee-selection';
import {
    allowanceRowsToBasis,
    prorateAllowanceRows,
    monthlyAllowanceFactor,
} from '@/lib/payroll-proration';
import { formatDeviceDateTime } from '@/lib/utils';
import {
    generate as generatePayroll,
    index as payrollsIndex,
    sendPayslips,
} from '@/routes/hris/payrolls';
import type { BreadcrumbItem } from '@/types';

type PayrollRun = {
    id: number;
    code: string;
    batch_purpose: 'regular' | 'additional';
    period: string;
    period_start: string;
    period_end: string;
    generated_at: string | null;
    is_saved: boolean;
    saved_at: string | null;
    status?: 'draft' | 'released';
    released_at?: string | null;
    released_by?: number | null;
    released_by_name?: string | null;
    is_locked?: boolean;
    locked_at?: string | null;
    locked_by?: number | null;
    locked_by_name?: string | null;
    is_locked_by_me?: boolean;
    employees_count: number;
    total_base_salary: string;
    total_allowances: string;
    total_deductions: string;
    total_net_salary: string;
    service_fee_total: string;
    unfiltered_employees_count?: number;
    unfiltered_total_net_salary?: string;
    type: string;
    thr_reference_date?: string | null;
};

type DendaBreakdownItem = {
    id: string;
    type: 'manual_denda' | 'late_attendance' | 'unrecorded_cutoff' | string;
    type_label?: string;
    reference_id?: number | null;
    date?: string | null;
    title?: string;
    description?: string;
    amount: number;
    is_half_day?: boolean;
    is_reverted: boolean;
    reverted_at?: string | null;
    reverted_by?: string | null;
};

type PayrollItem = {
    id: number;
    employee_id: number;
    employee_code?: string;
    employee_name?: string;
    employee_label: string;
    division_name?: string;
    hire_date?: string | null;
    offboarded_at?: string | null;
    employment_status?: string | null;
    employment_type?: string | null;
    is_whitelisted?: boolean;
    bank_name?: string | null;
    account_number?: string | null;
    account_holder_name?: string | null;
    unprorated_base_salary?: string | number | null;
    sub_company_label: string;
    can_send_payslip: boolean;
    base_salary: string;
    allowances_total: string;
    fixed_allowances_total?: string | number;
    variable_allowances_total?: string | number;
    bonus_total?: string | number;
    total_allowances?: string | number;
    is_prorated: boolean;
    calculation_basis?: {
        base_salary: number;
        fixed_allowances: Record<string, number>;
        fixed_allowance_proration?: Record<string, boolean>;
        daily_allowances?: Record<string, number>;
        daily_allowance_details?: Record<
            string,
            {
                name: string;
                daily_amount: number;
                half_pay_deduction?: number;
                valid_days: number;
                prorated_days?: number;
                total: number;
                base_total?: number;
                is_prorated?: boolean;
            }
        >;
        effective_daily_allowance_details?: Record<
            string,
            {
                name: string;
                daily_amount: number;
                half_pay_deduction?: number;
                valid_days: number;
                prorated_days?: number;
                total: number;
                base_total?: number;
                is_prorated?: boolean;
            }
        >;
        pph21_calculation?: {
            mode: string;
            missing_periods: string[];
            annual_tax?: number;
            previous_tax?: number;
            pkp?: number;
        };
        daily_allowance_manual_days?: number;
        generated_payable_days?: number;
        monthly_allowance_absence_days?: number;
        valid_attendance_days?: number;
        expected_working_days?: number;
        alpha_days?: number;
        alpha_dates?: string[];
        has_alpha?: boolean;
        leave_days?: number;
        tax_overpayment?: number;
        tax_overpayment_method?: string;
        monthly: boolean;
    };
    valid_attendance_days?: number | null;
    expected_working_days?: number | null;
    alpha_days?: number | null;
    alpha_dates?: string[];
    has_alpha?: boolean;
    leave_days?: number | null;
    daily_allowance_details?: Record<
        string,
        {
            name: string;
            daily_amount: number;
                half_pay_deduction?: number;
            valid_days: number;
            prorated_days?: number;
            total: number;
            base_total?: number;
            is_prorated?: boolean;
        }
    >;
    tax_reviewed?: boolean;
    proration_working_days: number | null;
    proration_payable_days: number | null;
    proration_factor: string | number;
    pph21_method: string | null;
    pph21_rate: string | number;
    pph21_allowance: string | number;
    pph21_deduction: string | number;
    pph21_company_borne: string | number;
    bpjs_kesehatan_company?: string | number;
    bpjs_kesehatan_employee?: string | number;
    bpjs_jkk_company?: string | number;
    bpjs_jkm_company?: string | number;
    bpjs_jht_company?: string | number;
    bpjs_jht_employee?: string | number;
    bpjs_jp_company?: string | number;
    bpjs_jp_employee?: string | number;
    bpjs_total_company?: string | number;
    bpjs_total_employee?: string | number;
    private_insurance_name?: string | null;
    private_insurance_nominal?: string | number | null;
    kasbon_deduction: string;
    denda_deduction: string;
    company_saving_deduction?: string;
    company_saving_benefit?: string;
    denda_breakdown?: DendaBreakdownItem[];
    late_deduction?: string | number;
    attendance_deduction?: string | number;
    unpaid_leave_deduction: string;
    manual_deduction_total?: string | number;
    manual_deduction_breakdown?: Record<string, number>;
    deductions_total: string;
    net_salary: string;
    allowance_breakdown: Record<string, number>;
    variable_allowance_breakdown: Record<string, number>;
    bonus_breakdown: Record<string, number>;
    overtime_hours: string | number;
    overtime_pay: string | number;
    thr_months_of_service?: number | null;
    thr_amount?: string | number;
};

type CompensationRow = { name: string; amount: string; prorate?: boolean };

type ExistingPeriod = {
    period: string;
    batches_count: number;
    total_employees: number;
    total_net_salary: number;
    has_released: boolean;
    latest_created_at?: string | null;
};

type PageProps = {
    period: string;
    run: PayrollRun | null;
    batches: PayrollRun[];
    existingPeriods?: ExistingPeriod[];
    items: PayrollItem[];
    type: string;
    sub_company_id: string;
    employeeOptions: Array<{
        id: number;
        employee_code?: string;
        full_name?: string;
        label: string;
        sub_company_label: string;
        service_fee_points: string | number;
        payroll_status: PayrollEmployeeStatus;
        employment_status?: string;
        is_active?: boolean;
        offboarded_at?: string | null;
        has_prorata?: boolean;
        is_default?: boolean;
        regular_paid?: boolean;
        sub_company_id?: number | null;
    }>;
    resignedEmployeeOptions?: Array<{
        id: number;
        employee_code: string;
        full_name: string;
        label: string;
        offboarded_at: string | null;
        sub_company_label: string;
        division_name: string;
        base_salary: number;
    }>;
    subCompanies: Array<{ id: number; label: string }>;
    payrollSettings?: {
        payroll_cutoff_day?: string;
        payroll_period_start_day?: string | null;
        payroll_cutoff_anchor_date?: string | null;
        payroll_cutoff_working_days?: number;
        payroll_cutoff_workweek?: '5_days' | '6_days';
        payroll_cutoff_skip_holidays?: boolean;
        public_holiday_dates?: string[];
    };
    payrollReadiness: {
        period: string;
        status: 'ready' | 'warning' | 'error';
        warning_count: number;
        error_count: number;
        checks: Array<{
            key: string;
            label: string;
            complete: boolean;
            severity: 'warning' | 'error';
            description: string;
            action_url?: string;
        }>;
    };
};

const formatPeriodMonthYear = (periodYm: string) => {
    if (!periodYm || !periodYm.includes('-')) return periodYm;
    const [year, month] = periodYm.split('-');
    const monthNames = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];
    const mIndex = parseInt(month, 10) - 1;
    if (mIndex >= 0 && mIndex < 12) {
        return `${monthNames[mIndex]} ${year}`;
    }
    return periodYm;
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Payroll',
        href: payrollsIndex(),
    },
];

const formatCurrency = (value: null | number | string) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
};

const formNumber = (value: null | number | string | undefined) =>
    value == null ? '' : String(Math.round(Number(value)));

const parseEmployeeLabel = (label: string) => {
    const [code, ...nameParts] = label.split(' - ');
    return {
        code: code ?? '-',
        name: nameParts.join(' - ') || label,
    };
};

const getEmploymentBadgeLabel = (
    status?: string | null,
    type?: string | null,
) => {
    if (status === 'probation') {
        return 'Probation';
    }
    if (type === 'PKWT') {
        return 'PKWT';
    }
    if (type === 'PKWTT') {
        return 'PKWTT';
    }
    if (type) {
        return type;
    }
    if (status === 'active') {
        return 'PKWTT';
    }
    return null;
};

const pph21Label = (method: string | null) => {
    if (method === 'ter_bulanan') {
        return 'TER Bulanan';
    }

    if (method === 'ter_bulanan_net') {
        return 'TER Bulanan (Net)';
    }

    if (method === 'ter_bulanan_gross_up') {
        return 'TER Bulanan (Gross Up)';
    }

    if (method === 'ter_harian') {
        return 'TER Harian';
    }

    if (method === 'gross') {
        return 'Gross';
    }

    if (method === 'net') {
        return 'Net';
    }

    if (method === 'gross_up') {
        return 'Gross Up';
    }

    return '-';
};

const isHalfDayEntry = (e: DendaBreakdownItem): boolean => {
    return (
        Boolean(e.is_half_day) ||
        (e.description?.toLowerCase().includes('setengah hari') ?? false) ||
        (e.title?.toLowerCase().includes('setengah hari') ?? false)
    );
};

const getLateDeduction = (item: PayrollItem): number => {
    if (item.late_deduction !== undefined && item.late_deduction !== null) {
        return Number(item.late_deduction);
    }
    const breakdown = item.denda_breakdown ?? [];
    if (breakdown.length > 0) {
        return breakdown
            .filter(
                (e) =>
                    !e.is_reverted &&
                    e.type !== 'unrecorded_cutoff' &&
                    !(e.type === 'late_attendance' && isHalfDayEntry(e)),
            )
            .reduce((sum, e) => sum + Number(e.amount ?? 0), 0);
    }
    return Number(item.denda_deduction ?? 0);
};

const getAttendanceDeduction = (item: PayrollItem): number => {
    if (
        item.attendance_deduction !== undefined &&
        item.attendance_deduction !== null
    ) {
        return Number(item.attendance_deduction);
    }
    const breakdown = item.denda_breakdown ?? [];
    if (breakdown.length > 0) {
        return breakdown
            .filter(
                (e) =>
                    !e.is_reverted &&
                    (e.type === 'unrecorded_cutoff' ||
                        (e.type === 'late_attendance' && isHalfDayEntry(e))),
            )
            .reduce((sum, e) => sum + Number(e.amount ?? 0), 0);
    }
    return 0;
};

const getFixedAllowancesTotal = (item: PayrollItem): number => {
    if (
        item.fixed_allowances_total !== undefined &&
        item.fixed_allowances_total !== null
    ) {
        return Number(item.fixed_allowances_total);
    }
    const breakdown = item.allowance_breakdown ?? {};
    const sum = Object.values(breakdown).reduce(
        (acc, val) => acc + Number(val || 0),
        0,
    );
    if (sum === 0 && Number(item.allowances_total || 0) > 0) {
        const varSum = Object.values(
            item.variable_allowance_breakdown ?? {},
        ).reduce((acc, val) => acc + Number(val || 0), 0);
        const bonSum = Object.values(item.bonus_breakdown ?? {}).reduce(
            (acc, val) => acc + Number(val || 0),
            0,
        );
        return Math.max(
            0,
            Number(item.allowances_total || 0) - varSum - bonSum,
        );
    }
    return sum;
};

const getVariableAllowancesTotal = (item: PayrollItem): number => {
    if (
        item.variable_allowances_total !== undefined &&
        item.variable_allowances_total !== null
    ) {
        return Number(item.variable_allowances_total);
    }
    const breakdown = item.variable_allowance_breakdown ?? {};
    return Object.values(breakdown).reduce(
        (acc, val) => acc + Number(val || 0),
        0,
    );
};

const getBonusTotal = (item: PayrollItem): number => {
    if (item.bonus_total !== undefined && item.bonus_total !== null) {
        return Number(item.bonus_total);
    }
    const breakdown = item.bonus_breakdown ?? {};
    return Object.values(breakdown).reduce(
        (acc, val) => acc + Number(val || 0),
        0,
    );
};

const getTotalTunjangan = (item: PayrollItem): number => {
    if (item.total_allowances !== undefined && item.total_allowances !== null) {
        return Number(item.total_allowances);
    }
    return (
        getFixedAllowancesTotal(item) +
        getVariableAllowancesTotal(item) +
        Number(item.overtime_pay || 0) +
        getBonusTotal(item)
    );
};

export default function PayrollPage() {
    const {
        period,
        run,
        batches,
        existingPeriods = [],
        items,
        type,
        sub_company_id,
        employeeOptions,
        resignedEmployeeOptions = [],
        subCompanies,
        payrollSettings,
        payrollReadiness,
    } = usePage<PageProps>().props;
    const { subscription } = usePage().props;
    const isLocked =
        subscription?.locked_features?.includes('payroll') ?? false;

    const [periodState, setPeriodState] = useState(period);
    const [subCompanyState, setSubCompanyState] = useState(
        sub_company_id || '__all',
    );
    const [sendingPayslips, setSendingPayslips] = useState(false);
    const [employeeStatusFilter, setEmployeeStatusFilter] =
        useState<PayrollEmployeeFilters['status']>('default');
    const [availableSearchInput, setAvailableSearchInput] = useState('');
    const [selectedSearchInput, setSelectedSearchInput] = useState('');
    const [recentlyAddedIds, setRecentlyAddedIds] = useState<number[]>([]);
    const selectedListContainerRef = useRef<HTMLDivElement>(null);
    const [bulkCompOpen, setBulkCompOpen] = useState(false);
    const bulkCompForm = useForm<{
        employee_ids: number[];
        component_type: 'allowance' | 'deduction';
        name: string;
        amount: string;
        calculation_type: 'monthly' | 'daily';
        effective_start_date: string;
        effective_end_date: string;
    }>({
        employee_ids: [],
        component_type: 'allowance',
        name: '',
        amount: '',
        calculation_type: 'monthly',
        effective_start_date: '',
        effective_end_date: '',
    });
    const bulkCompEmployees = employeeOptions.filter(
        (employee) => employee.payroll_status !== 'inactive' &&
            (subCompanyState === '__all' || String(employee.sub_company_id) === subCompanyState),
    );
    const [generateDialogOpen, setGenerateDialogOpen] = useState(false);
    const [viewPeriodsDialogOpen, setViewPeriodsDialogOpen] = useState(false);
    const [noDataDialogOpen, setNoDataDialogOpen] = useState(false);
    const [noDataPeriod, setNoDataPeriod] = useState<string | null>(null);
    const [searchPeriodInput, setSearchPeriodInput] = useState(period);
    const [addResignedDialogOpen, setAddResignedDialogOpen] = useState(false);
    const [sendingPayslipItemIds, setSendingPayslipItemIds] = useState<
        number[]
    >([]);
    const workingDaysCutoffOptions = {
        anchorDate: payrollSettings?.payroll_cutoff_anchor_date,
        workingDays: payrollSettings?.payroll_cutoff_working_days,
        workweek: payrollSettings?.payroll_cutoff_workweek,
        skipHolidays: payrollSettings?.payroll_cutoff_skip_holidays,
        holidayDates: payrollSettings?.public_holiday_dates,
    };
    const initialPeriodRange = getPeriodDateRange(
        period,
        payrollSettings?.payroll_cutoff_day,
        payrollSettings?.payroll_period_start_day,
        workingDaysCutoffOptions,
    );
    const generateForm = useForm({
        period,
        period_start: initialPeriodRange?.start ?? '',
        period_end: initialPeriodRange?.end ?? '',
        employee_scope: 'all',
        batch_purpose: 'regular',
        selected_employee_ids: [] as number[],
        run_id: null as number | null,
        excluded_employee_ids: [] as number[],
        service_fee_total: '',
    });
    const addResignedForm = useForm({
        employee_id: '',
        base_salary: '',
        fixed_allowances: [] as CompensationRow[],
        variable_allowances: [] as CompensationRow[],
        bonuses: [] as CompensationRow[],
        manual_deductions: [] as CompensationRow[],
        notes: '',
    });
    const [editingItem, setEditingItem] = useState<PayrollItem | null>(null);
    const [salaryEdited, setSalaryEdited] = useState(false);
    const [fixedAllowancesEdited, setFixedAllowancesEdited] = useState(false);
    const [dendaModalItem, setDendaModalItem] = useState<PayrollItem | null>(
        null,
    );
    const [revertingDendaId, setRevertingDendaId] = useState<string | null>(
        null,
    );
    const [unlockDialogOpen, setUnlockDialogOpen] = useState(false);
    const [unlockPin, setUnlockPin] = useState('');
    const [isLockSubmitting, setIsLockSubmitting] = useState(false);
    const [releaseDialogOpen, setReleaseDialogOpen] = useState(false);
    const [taxOverpaymentDialogOpen, setTaxOverpaymentDialogOpen] =
        useState(false);
    const [releaseTaxConfirmed, setReleaseTaxConfirmed] = useState(false);
    const [releaseError, setReleaseError] = useState('');
    const [isReleaseSubmitting, setIsReleaseSubmitting] = useState(false);
    const [deleteBatchDialogOpen, setDeleteBatchDialogOpen] = useState(false);
    const [isDeletingBatch, setIsDeletingBatch] = useState(false);
    const [deletingItem, setDeletingItem] = useState<PayrollItem | null>(null);
    const [isDeletingItem, setIsDeletingItem] = useState(false);
    const [selectedItemIds, setSelectedItemIds] = useState<number[]>([]);
    const [bulkDeleteStaffOpen, setBulkDeleteStaffOpen] = useState(false);
    const [isBulkDeletingStaff, setIsBulkDeletingStaff] = useState(false);
    const [sortKey, setSortKey] = useState<string>('employee');
    const [sortOrder, setSortOrder] = useState<'asc' | 'desc'>('asc');

    const isPayrollVoid = Boolean(run && run.status === 'void');
    const isPayrollReleased = Boolean(
        run && (run.status === 'released' || run.is_saved),
    );
    const isPayrollDraft = Boolean(run && !isPayrollReleased && !isPayrollVoid);

    const selectedDendaItem = useMemo(() => {
        if (!dendaModalItem) return null;
        return items.find((i) => i.id === dendaModalItem.id) ?? dendaModalItem;
    }, [items, dendaModalItem]);

    const manualNetSalary = useMemo(() => {
        const base = Number(addResignedForm.data.base_salary) || 0;
        const fixedAll = addResignedForm.data.fixed_allowances.reduce(
            (acc, r) => acc + (Number(r.amount) || 0),
            0,
        );
        const varAll = addResignedForm.data.variable_allowances.reduce(
            (acc, r) => acc + (Number(r.amount) || 0),
            0,
        );
        const bon = addResignedForm.data.bonuses.reduce(
            (acc, r) => acc + (Number(r.amount) || 0),
            0,
        );
        const ded = addResignedForm.data.manual_deductions.reduce(
            (acc, r) => acc + (Number(r.amount) || 0),
            0,
        );
        return Math.max(0, base + fixedAll + varAll + bon - ded);
    }, [addResignedForm.data]);

    const handleAddResignedSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!run) return;
        addResignedForm.post(`/hris/payrolls/${run.id}/items`, {
            preserveScroll: true,
            onSuccess: () => {
                setAddResignedDialogOpen(false);
                addResignedForm.reset();
            },
        });
    };

    const handleOpenViewPeriods = () => {
        if (!existingPeriods || existingPeriods.length === 0) {
            setNoDataPeriod(null);
            setNoDataDialogOpen(true);
        } else {
            setSearchPeriodInput(periodState || period);
            setViewPeriodsDialogOpen(true);
        }
    };

    const employeeFilters: PayrollEmployeeFilters = {
        status: employeeStatusFilter,
        subCompany: subCompanyState,
        scope: generateForm.data.employee_scope,
    };
    const filteredEmployeeOptions = filterPayrollEmployees(
        employeeOptions,
        employeeFilters,
    );
    const filteredAvailableEmployees = useMemo(() => {
        if (!availableSearchInput.trim()) return filteredEmployeeOptions;
        const q = availableSearchInput.toLowerCase().trim();
        return filteredEmployeeOptions.filter(
            (e) =>
                e.label.toLowerCase().includes(q) ||
                (e.sub_company_label &&
                    e.sub_company_label.toLowerCase().includes(q)),
        );
    }, [filteredEmployeeOptions, availableSearchInput]);

    const selectedEmployeesList = useMemo(() => {
        const selectedMap = new Map(employeeOptions.map((e) => [e.id, e]));
        return generateForm.data.selected_employee_ids
            .map((id) => selectedMap.get(id))
            .filter(Boolean) as typeof employeeOptions;
    }, [employeeOptions, generateForm.data.selected_employee_ids]);

    const filteredSelectedEmployees = useMemo(() => {
        if (!selectedSearchInput.trim()) return selectedEmployeesList;
        const q = selectedSearchInput.toLowerCase().trim();
        return selectedEmployeesList.filter(
            (e) =>
                e.label.toLowerCase().includes(q) ||
                (e.sub_company_label &&
                    e.sub_company_label.toLowerCase().includes(q)),
        );
    }, [selectedEmployeesList, selectedSearchInput]);

    const handleAddEmployee = (employeeId: number) => {
        if (!generateForm.data.selected_employee_ids.includes(employeeId)) {
            generateForm.setData('selected_employee_ids', [
                ...generateForm.data.selected_employee_ids,
                employeeId,
            ]);
            setRecentlyAddedIds((prev) => [...prev, employeeId]);
            setTimeout(() => {
                setRecentlyAddedIds((prev) =>
                    prev.filter((id) => id !== employeeId),
                );
            }, 1200);

            requestAnimationFrame(() => {
                if (selectedListContainerRef.current) {
                    selectedListContainerRef.current.scrollTo({
                        top: selectedListContainerRef.current.scrollHeight,
                        behavior: 'smooth',
                    });
                }
            });
        }
    };

    const handleRemoveEmployee = (employeeId: number) => {
        generateForm.setData(
            'selected_employee_ids',
            generateForm.data.selected_employee_ids.filter(
                (id) => id !== employeeId,
            ),
        );
        setRecentlyAddedIds((prev) => prev.filter((id) => id !== employeeId));
    };

    const handleAddAllFiltered = () => {
        const isRegularBatch = generateForm.data.batch_purpose === 'regular';
        const isCurrent = periodState === period;
        const eligibleIds = filteredAvailableEmployees
            .filter((e) => !(isRegularBatch && isCurrent && e.regular_paid))
            .map((e) => e.id);
        const newIds = eligibleIds.filter(
            (id) => !generateForm.data.selected_employee_ids.includes(id),
        );
        if (newIds.length === 0) return;

        generateForm.setData('selected_employee_ids', [
            ...new Set([
                ...generateForm.data.selected_employee_ids,
                ...eligibleIds,
            ]),
        ]);
        setRecentlyAddedIds((prev) => [...prev, ...newIds]);
        setTimeout(() => {
            setRecentlyAddedIds((prev) =>
                prev.filter((id) => !newIds.includes(id)),
            );
        }, 1200);

        requestAnimationFrame(() => {
            if (selectedListContainerRef.current) {
                selectedListContainerRef.current.scrollTo({
                    top: selectedListContainerRef.current.scrollHeight,
                    behavior: 'smooth',
                });
            }
        });
    };

    const handleResetToDefault = () => {
        setEmployeeStatusFilter('default');
        setAvailableSearchInput('');
        setRecentlyAddedIds([]);
        autoSelectEmployees(
            { status: 'default' },
            generateForm.data.batch_purpose,
            periodState,
        );
    };

    const handleClearSelected = () => {
        setRecentlyAddedIds([]);
        generateForm.setData('selected_employee_ids', []);
    };

    const renderStatusBadge = (status: PayrollEmployeeStatus) => {
        switch (status) {
            case 'active':
                return (
                    <Badge
                        variant="outline"
                        className="h-4 border-emerald-200 bg-emerald-50 px-1.5 py-0 text-[10px] font-normal text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        Aktif
                    </Badge>
                );
            case 'resigned':
                return (
                    <Badge
                        variant="outline"
                        className="h-4 border-amber-200 bg-amber-50 px-1.5 py-0 text-[10px] font-normal text-amber-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                    >
                        Resign (Prorata)
                    </Badge>
                );
            case 'inactive':
                return (
                    <Badge
                        variant="outline"
                        className="h-4 border-slate-200 bg-slate-100 px-1.5 py-0 text-[10px] font-normal text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400"
                    >
                        Nonaktif
                    </Badge>
                );
            default:
                return (
                    <Badge
                        variant="outline"
                        className="h-4 px-1.5 py-0 text-[10px] font-normal"
                    >
                        {status}
                    </Badge>
                );
        }
    };
    const autoSelectEmployees = (
        overrides: Partial<PayrollEmployeeFilters> = {},
        batchPurpose = generateForm.data.batch_purpose,
        targetPeriod = periodState,
    ) => {
        generateForm.setData(
            'selected_employee_ids',
            selectablePayrollEmployeeIds(
                filterPayrollEmployees(employeeOptions, {
                    ...employeeFilters,
                    ...overrides,
                }),
                batchPurpose,
                targetPeriod === period,
            ),
        );
    };

    const handleOpenGenerate = (targetPeriod?: string) => {
        const periodToUse = targetPeriod || periodState || period;
        const defaultRange = getPeriodDateRange(
            periodToUse,
            payrollSettings?.payroll_cutoff_day,
            payrollSettings?.payroll_period_start_day,
            workingDaysCutoffOptions,
        );
        const nextSelectedIds = selectablePayrollEmployeeIds(
            filterPayrollEmployees(employeeOptions, {
                ...employeeFilters,
                status: 'default',
            }),
            generateForm.data.batch_purpose,
            periodToUse === period,
        );
        setPeriodState(periodToUse);
        setEmployeeStatusFilter('default');
        setAvailableSearchInput('');
        setSelectedSearchInput('');
        generateForm.setData((prev) => ({
            ...prev,
            period: periodToUse,
            period_start: defaultRange?.start ?? '',
            period_end: defaultRange?.end ?? '',
            run_id: null,
            selected_employee_ids: nextSelectedIds,
        }));
        setGenerateDialogOpen(true);
    };

    const handleToggleRevertDenda = (
        item: PayrollItem,
        dendaId: string,
        currentIsReverted: boolean,
    ) => {
        if (!run) return;
        setRevertingDendaId(dendaId);
        router.post(
            `/hris/payrolls/${run.id}/items/${item.id}/revert-denda`,
            {
                denda_id: dendaId,
                action: currentIsReverted ? 'restore' : 'revert',
            },
            {
                preserveScroll: true,
                onFinish: () => setRevertingDendaId(null),
            },
        );
    };

    const handleRevertAllDenda = (item: PayrollItem) => {
        if (!run) return;
        setRevertingDendaId('all');
        router.post(
            `/hris/payrolls/${run.id}/items/${item.id}/revert-denda`,
            {
                denda_id: 'all',
                action: 'revert',
            },
            {
                preserveScroll: true,
                onFinish: () => setRevertingDendaId(null),
            },
        );
    };

    const handleSort = (key: string) => {
        if (sortKey === key) {
            setSortOrder((current) => (current === 'asc' ? 'desc' : 'asc'));
        } else {
            setSortKey(key);
            setSortOrder('asc');
        }
    };

    const sortedItems = useMemo(() => {
        const list = [...items];
        list.sort((a, b) => {
            let valA: any = '';
            let valB: any = '';

            switch (sortKey) {
                case 'employee_code':
                    valA =
                        a.employee_code ||
                        parseEmployeeLabel(a.employee_label).code ||
                        '';
                    valB =
                        b.employee_code ||
                        parseEmployeeLabel(b.employee_label).code ||
                        '';
                    break;
                case 'employee':
                    valA =
                        a.employee_name ||
                        parseEmployeeLabel(a.employee_label).name ||
                        '';
                    valB =
                        b.employee_name ||
                        parseEmployeeLabel(b.employee_label).name ||
                        '';
                    break;
                case 'division':
                    valA = a.division_name || '';
                    valB = b.division_name || '';
                    break;
                case 'dates':
                    valA = a.hire_date || '';
                    valB = b.hire_date || '';
                    break;
                case 'bank':
                    valA = a.bank_name || '';
                    valB = b.bank_name || '';
                    break;
                case 'valid_attendance_days':
                    valA = Number(a.valid_attendance_days ?? -1);
                    valB = Number(b.valid_attendance_days ?? -1);
                    break;
                case 'alpha_days':
                    valA = Number(a.alpha_days ?? 0);
                    valB = Number(b.alpha_days ?? 0);
                    break;
                case 'base_salary':
                    valA = Number(a.base_salary ?? 0);
                    valB = Number(b.base_salary ?? 0);
                    break;
                case 'allowances_total':
                case 'fixed_allowances_total':
                    valA = getFixedAllowancesTotal(a);
                    valB = getFixedAllowancesTotal(b);
                    break;
                case 'variable_allowances_total':
                    valA = getVariableAllowancesTotal(a);
                    valB = getVariableAllowancesTotal(b);
                    break;
                case 'overtime_pay':
                    valA = Number(a.overtime_pay ?? 0);
                    valB = Number(b.overtime_pay ?? 0);
                    break;
                case 'bonus_total':
                    valA = getBonusTotal(a);
                    valB = getBonusTotal(b);
                    break;
                case 'total_allowances':
                    valA = getTotalTunjangan(a);
                    valB = getTotalTunjangan(b);
                    break;
                case 'pph21_rate':
                    valA = Number(a.pph21_rate ?? 0);
                    valB = Number(b.pph21_rate ?? 0);
                    break;
                case 'bpjs':
                    valA =
                        Number(a.bpjs_total_employee ?? 0) +
                        Number(a.bpjs_total_company ?? 0);
                    valB =
                        Number(b.bpjs_total_employee ?? 0) +
                        Number(b.bpjs_total_company ?? 0);
                    break;
                case 'kasbon_deduction':
                    valA = Number(a.kasbon_deduction ?? 0);
                    valB = Number(b.kasbon_deduction ?? 0);
                    break;
                case 'denda_deduction':
                    valA = Number(a.denda_deduction ?? 0);
                    valB = Number(b.denda_deduction ?? 0);
                    break;
                case 'late_deduction':
                    valA = getLateDeduction(a);
                    valB = getLateDeduction(b);
                    break;
                case 'attendance_deduction':
                    valA = getAttendanceDeduction(a);
                    valB = getAttendanceDeduction(b);
                    break;
                case 'unpaid_leave_deduction':
                    valA = Number(a.unpaid_leave_deduction ?? 0);
                    valB = Number(b.unpaid_leave_deduction ?? 0);
                    break;
                case 'deductions_total':
                    valA = Number(a.deductions_total ?? 0);
                    valB = Number(b.deductions_total ?? 0);
                    break;
                case 'net_salary':
                    valA = Number(a.net_salary ?? 0);
                    valB = Number(b.net_salary ?? 0);
                    break;
                case 'thr_months_of_service':
                    valA = Number(a.thr_months_of_service ?? 0);
                    valB = Number(b.thr_months_of_service ?? 0);
                    break;
                case 'thr_amount':
                    valA = Number(a.thr_amount ?? 0);
                    valB = Number(b.thr_amount ?? 0);
                    break;
                default:
                    valA = a.id;
                    valB = b.id;
                    break;
            }

            if (typeof valA === 'number' && typeof valB === 'number') {
                return sortOrder === 'asc' ? valA - valB : valB - valA;
            }

            const strA = String(valA).toLowerCase();
            const strB = String(valB).toLowerCase();
            if (strA < strB) return sortOrder === 'asc' ? -1 : 1;
            if (strA > strB) return sortOrder === 'asc' ? 1 : -1;
            return 0;
        });
        return list;
    }, [items, sortKey, sortOrder]);
    const [fixedAllowanceBasis, setFixedAllowanceBasis] = useState<
        CompensationRow[]
    >([]);
    const editItemForm = useForm({
        base_salary: '',
        allowances_total: '',
        fixed_allowances: [] as CompensationRow[],
        proration_payable_days: '' as string,
        tax_reviewed: false,
        variable_allowances: [] as CompensationRow[],
        bonuses: [] as CompensationRow[],
        overtime_hours: '',
        overtime_pay: '',
        pph21_rate: '',
        pph21_allowance: '',
        pph21_deduction: '',
        pph21_company_borne: '',
        kasbon_deduction: '',
        denda_deduction: '',
        manual_deductions: [] as CompensationRow[],
    });
    const thrForm = useForm({ reference_date: '' });

    const totals = useMemo(() => {
        const overtime = items.reduce(
            (sum, item) => sum + Number(item.overtime_pay ?? 0),
            0,
        );
        const thr = items.reduce(
            (sum, item) => sum + Number(item.thr_amount ?? 0),
            0,
        );

        if (run) {
            return {
                employees: run.employees_count,
                gross:
                    Number(run.total_base_salary ?? 0) +
                    Number(run.total_allowances ?? 0),
                deductions: Number(run.total_deductions ?? 0),
                net: Number(run.total_net_salary ?? 0),
                overtime,
                thr,
            };
        }

        const gross = items.reduce(
            (sum, item) =>
                sum +
                Number(item.base_salary ?? 0) +
                Number(item.allowances_total ?? 0),
            0,
        );
        const deductions = items.reduce(
            (sum, item) => sum + Number(item.deductions_total ?? 0),
            0,
        );
        const net = items.reduce(
            (sum, item) => sum + Number(item.net_salary ?? 0),
            0,
        );

        return {
            employees: items.length,
            gross,
            deductions,
            net,
            overtime,
            thr,
        };
    }, [items, run]);

    const applyPeriodFilter = () => {
        router.get(
            payrollsIndex.url(),
            {
                period: periodState,
                type,
                run_id: periodState === period ? run?.id : undefined,
                sub_company_id:
                    subCompanyState === '__all' ? undefined : subCompanyState,
            },
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const handleGenerate = () => {
        const selectableIds = new Set(
            selectablePayrollEmployeeIds(
                filteredEmployeeOptions,
                generateForm.data.batch_purpose,
                periodState === period,
            ),
        );
        generateForm.transform((data) => ({
            ...data,
            period: periodState,
            period_start: data.period_start || undefined,
            period_end: data.period_end || undefined,
            selected_employee_ids: data.selected_employee_ids.filter((id) =>
                selectableIds.has(id),
            ),
        }));
        generateForm.post(generatePayroll.url(), {
            preserveScroll: true,
            onSuccess: () => setGenerateDialogOpen(false),
            onError: (errors) => {
                console.error('Generate payroll validation errors:', errors);
                window.setTimeout(() => {
                    document
                        .getElementById('generate-payroll-errors')
                        ?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 50);
            },
        });
    };

    const handleGenerateTHR = () => {
        thrForm.post('/hris/payrolls/thr/generate', {
            preserveScroll: true,
            onSuccess: () => setGenerateDialogOpen(false),
        });
    };

    const startEditItem = (item: PayrollItem) => {
        setEditingItem(item);
        setSalaryEdited(false);
        setFixedAllowancesEdited(false);

        const isMonthlyProratable =
            Boolean(item.calculation_basis?.monthly) &&
            run?.batch_purpose !== 'additional' &&
            Boolean(item.proration_working_days);
        const initialFactor = isMonthlyProratable
            ? Number(
                  item.proration_payable_days ?? item.proration_working_days,
              ) / Number(item.proration_working_days)
            : 1;
        const initialMonthlyFactor = monthlyAllowanceFactor(
            initialFactor,
            item.calculation_basis?.monthly_allowance_absence_days ?? 0,
            Number(item.proration_working_days ?? 0),
        );
        const hasBasisFixedAllowances =
            item.calculation_basis?.fixed_allowances !== undefined;
        const monthlySource =
            item.calculation_basis?.fixed_allowances ??
            item.allowance_breakdown ??
            {};

        setFixedAllowanceBasis(
            Object.entries(monthlySource).map(([name, amount]) => ({
                name,
                prorate: item.calculation_basis?.fixed_allowance_proration?.[name] ?? true,
                amount: String(
                    hasBasisFixedAllowances
                        ? Number(amount)
                        : Number(amount) /
                              (initialMonthlyFactor > 0
                                  ? initialMonthlyFactor
                                  : 1),
                ),
            })),
        );

        editItemForm.setData({
            base_salary: formNumber(item.base_salary),
            fixed_allowances: Object.entries(monthlySource).map(
                ([name, amount]) => ({
                    name,
                    prorate: item.calculation_basis?.fixed_allowance_proration?.[name] ?? true,
                    amount: formNumber(
                        hasBasisFixedAllowances
                            ? Number(amount) * (item.calculation_basis?.fixed_allowance_proration?.[name] === false ? 1 : initialMonthlyFactor)
                            : amount,
                    ),
                }),
            ),
            proration_payable_days:
                item.calculation_basis?.monthly &&
                run?.batch_purpose !== 'additional'
                    ? String(item.proration_payable_days ?? '')
                    : '',
            tax_reviewed: Boolean(item.tax_reviewed),
            allowances_total: formNumber(item.allowances_total),
            variable_allowances: Object.entries(
                item.variable_allowance_breakdown ?? {},
            ).map(([name, amount]) => ({
                name,
                amount: formNumber(amount),
            })),
            bonuses: Object.entries(item.bonus_breakdown ?? {}).map(
                ([name, amount]) => ({
                    name,
                    amount: formNumber(amount),
                }),
            ),
            overtime_hours: String(Number(item.overtime_hours ?? 0)),
            overtime_pay: formNumber(item.overtime_pay),
            pph21_rate: item.pph21_method?.startsWith('ter_bulanan')
                ? String(item.pph21_rate ?? 0)
                : formNumber(item.pph21_rate),
            pph21_allowance: formNumber(item.pph21_allowance),
            pph21_deduction: formNumber(item.pph21_deduction),
            pph21_company_borne: formNumber(item.pph21_company_borne),
            kasbon_deduction: formNumber(item.kasbon_deduction),
            denda_deduction: formNumber(item.denda_deduction),
            manual_deductions: Object.entries(
                item.manual_deduction_breakdown ?? {},
            ).map(([name, amount]) => ({
                name,
                amount: formNumber(amount),
            })),
        });
    };

    const closeEditItem = () => {
        setEditingItem(null);
        setSalaryEdited(false);
        setFixedAllowancesEdited(false);
        editItemForm.clearErrors();
        editItemForm.reset();
    };

    const submitEditItem = () => {
        if (!run || !editingItem) {
            return;
        }

        editItemForm.transform((data) => {
            const payload: Record<string, unknown> = { ...data };
            delete payload.base_salary;
            delete payload.fixed_allowances;
            if (salaryEdited) {
                payload.base_salary = data.base_salary;
            }
            if (fixedAllowancesEdited) {
                payload.fixed_allowances = fixedAllowanceBasis;
            }
            return payload;
        });
        editItemForm.put(`/hris/payrolls/${run.id}/items/${editingItem.id}`, {
            preserveScroll: true,
            onSuccess: closeEditItem,
        });
    };

    const handleRelease = () => {
        if (!run) return;
        setReleaseError('');
        setIsReleaseSubmitting(true);
        router.post(
            `/hris/payrolls/${run.id}/release`,
            { confirm_tax_reviewed: releaseTaxConfirmed },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setReleaseTaxConfirmed(false);
                    setReleaseDialogOpen(false);
                },
                onError: (errors) => {
                    setReleaseError(Object.values(errors).flat().join('\n'));
                },
                onFinish: () => setIsReleaseSubmitting(false),
            },
        );
    };

    const handleSendPayslips = () => {
        if (!run) {
            return;
        }

        setSendingPayslips(true);

        router.post(
            sendPayslips.url(run.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setSendingPayslips(false),
            },
        );
    };

    const handleLock = () => {
        if (!run || isPayrollReleased) return;
        setIsLockSubmitting(true);
        router.post(
            `/hris/payrolls/${run.id}/lock`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setIsLockSubmitting(false),
            },
        );
    };

    const handleUnlock = (e: React.FormEvent) => {
        e.preventDefault();
        if (!run || isPayrollReleased || !unlockPin) return;
        setIsLockSubmitting(true);
        router.post(
            `/hris/payrolls/${run.id}/lock`,
            { pin: unlockPin },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setUnlockDialogOpen(false);
                    setUnlockPin('');
                },
                onFinish: () => setIsLockSubmitting(false),
            },
        );
    };

    const handleSendPayslip = (item: PayrollItem) => {
        if (!run) {
            return;
        }

        setSendingPayslipItemIds((current) => [...current, item.id]);

        router.post(
            `/hris/payrolls/${run.id}/items/${item.id}/send-payslip`,
            {},
            {
                preserveScroll: true,
                onFinish: () =>
                    setSendingPayslipItemIds((current) =>
                        current.filter((id) => id !== item.id),
                    ),
            },
        );
    };

    const handleDeleteBatch = () => {
        if (!run) return;
        setIsDeletingBatch(true);
        router.delete(`/hris/payrolls/${run.id}`, {
            data: {
                sub_company_id:
                    subCompanyState === '__all' ? undefined : subCompanyState,
            },
            preserveScroll: true,
            onFinish: () => {
                setIsDeletingBatch(false);
                setDeleteBatchDialogOpen(false);
            },
        });
    };

    const allItemsSelected =
        items.length > 0 && items.every((i) => selectedItemIds.includes(i.id));

    const toggleSelectAllItems = () => {
        if (allItemsSelected) {
            setSelectedItemIds([]);
        } else {
            setSelectedItemIds(items.map((i) => i.id));
        }
    };

    const toggleSelectItem = (id: number) => {
        setSelectedItemIds((prev) =>
            prev.includes(id) ? prev.filter((i) => i !== id) : [...prev, id],
        );
    };

    const handleDeleteItem = () => {
        if (!run || !deletingItem) return;
        setIsDeletingItem(true);
        router.delete(`/hris/payrolls/${run.id}/items/${deletingItem.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                setSelectedItemIds((prev) =>
                    prev.filter((id) => id !== deletingItem.id),
                );
            },
            onFinish: () => {
                setIsDeletingItem(false);
                setDeletingItem(null);
            },
        });
    };

    const handleBulkDeleteStaff = () => {
        if (!run || selectedItemIds.length === 0) return;
        setIsBulkDeletingStaff(true);
        router.post(
            `/hris/payrolls/${run.id}/items/bulk-delete`,
            { item_ids: selectedItemIds },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedItemIds([]);
                    setBulkDeleteStaffOpen(false);
                },
                onFinish: () => setIsBulkDeletingStaff(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Payroll" />

            {isLocked && (
                <LockedFeatureBanner
                    featureName="Penggajian"
                    planRequired="core"
                />
            )}

            <div className="space-y-4 p-4">
                {isLocked && (
                    <LockedFeatureBanner
                        featureName="Penggajian"
                        planRequired="core"
                    />
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex gap-2">
                        <Button
                            variant={type === 'regular' ? 'default' : 'outline'}
                            size="sm"
                            onClick={() =>
                                router.get(
                                    payrollsIndex.url(),
                                    {
                                        period,
                                        type: 'regular',
                                        sub_company_id:
                                            subCompanyState === '__all'
                                                ? undefined
                                                : subCompanyState,
                                    },
                                    { replace: true, preserveScroll: true },
                                )
                            }
                        >
                            Payroll Reguler
                        </Button>
                        <Button
                            variant={type === 'thr' ? 'default' : 'outline'}
                            size="sm"
                            onClick={() =>
                                router.get(
                                    payrollsIndex.url(),
                                    {
                                        period,
                                        type: 'thr',
                                        sub_company_id:
                                            subCompanyState === '__all'
                                                ? undefined
                                                : subCompanyState,
                                    },
                                    { replace: true, preserveScroll: true },
                                )
                            }
                        >
                            THR
                        </Button>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => setBulkCompOpen(true)}
                            disabled={isLocked}
                        >
                            Bulk Tunjangan / Potongan
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={handleOpenViewPeriods}
                            className="gap-1.5"
                        >
                            <CalendarDays className="size-4" />
                            Lihat Periode
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => handleOpenGenerate()}
                            disabled={isLocked}
                            className="gap-1.5"
                        >
                            <Calculator className="size-4" />
                            {type === 'thr'
                                ? 'Generate THR'
                                : 'Generate Payroll'}
                        </Button>
                    </div>
                </div>

                {batches.length > 0 && (
                    <div className="grid gap-2">
                        <Label htmlFor="payroll-batch">Batch payroll</Label>
                        <div className="flex flex-wrap items-center gap-2">
                            <Select
                                value={String(run?.id ?? '')}
                                onValueChange={(value) =>
                                    router.get(
                                        payrollsIndex.url(),
                                        {
                                            period,
                                            type,
                                            run_id: value,
                                            sub_company_id:
                                                subCompanyState === '__all'
                                                    ? undefined
                                                    : subCompanyState,
                                        },
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <SelectTrigger
                                    id="payroll-batch"
                                    className="w-full sm:max-w-xl"
                                >
                                    <SelectValue placeholder="Pilih batch" />
                                </SelectTrigger>
                                <SelectContent>
                                    {batches.map((batch) => (
                                        <SelectItem
                                            key={batch.id}
                                            value={String(batch.id)}
                                        >
                                            {batch.code} ·{' '}
                                            {batch.batch_purpose ===
                                            'additional'
                                                ? 'Tambahan'
                                                : 'Reguler'}{' '}
                                            ·{' '}
                                            {batch.status === 'released'
                                                ? 'Dirilis'
                                                : 'Draft'}{' '}
                                            · {batch.employees_count} karyawan
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {run && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="default"
                                    disabled={
                                        isPayrollReleased ||
                                        Boolean(
                                            run.is_locked &&
                                            !run.is_locked_by_me,
                                        )
                                    }
                                    title={
                                        isPayrollReleased
                                            ? 'Batch payroll yang telah dirilis tidak dapat dihapus.'
                                            : run.is_locked &&
                                                !run.is_locked_by_me
                                              ? `Batch dikunci oleh ${run.locked_by_name ?? 'admin lain'}`
                                              : 'Hapus batch payroll ini'
                                    }
                                    className="border-destructive/30 whitespace-nowrap text-destructive hover:bg-destructive/10 hover:text-destructive disabled:opacity-50"
                                    onClick={() =>
                                        setDeleteBatchDialogOpen(true)
                                    }
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            )}
                        </div>
                    </div>
                )}

                <Card
                    className={
                        isPayrollVoid ? 'border-red-200 bg-red-50/70' : undefined
                    }
                >
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <CardTitle>
                                {type === 'thr' ? 'Kelola THR' : 'Kelola Payroll'}
                            </CardTitle>
                            <CardDescription>
                                {type === 'thr' ? 'THR' : 'Payroll'}{' '}
                                {formatPeriodMonthYear(periodState)} -{' '}
                                {items.length} Karyawan
                            </CardDescription>
                        </div>
                        {run && (
                            <div className="flex flex-wrap items-center gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    asChild
                                    className="border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 hover:text-sky-800"
                                >
                                    <a href={`/hris/payrolls/${run.id}/export/csv`}>
                                        <Download className="size-3.5" />
                                        CSV
                                    </a>
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    asChild
                                    className="border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 hover:text-emerald-800"
                                >
                                    <a href={`/hris/payrolls/${run.id}/export/excel`}>
                                        <Download className="size-3.5" />
                                        XLS
                                    </a>
                                </Button>
                                {(Boolean(run.is_locked) || isPayrollReleased) && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                className="border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 hover:text-indigo-800"
                                            >
                                                <Download className="size-3.5" />
                                                Export Bank
                                                <ChevronDown className="size-3.5" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem asChild>
                                                <a href={`/hris/payrolls/${run.id}/export/mandiri`}>
                                                    CSV Bank Mandiri
                                                </a>
                                            </DropdownMenuItem>
                                            <DropdownMenuItem asChild>
                                                <a href={`/hris/payrolls/${run.id}/export/bca`}>
                                                    CSV Bank BCA
                                                </a>
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                                <ExcelImportDialog
                                    title="Import / Export Tunjangan & Potongan Massal"
                                    description="Tambahkan tunjangan atau potongan karyawan secara massal via file Excel."
                                    triggerLabel="Import Kompensasi"
                                    templateUrl="/hris/payrolls/compensation/import-template"
                                    exportUrl="/hris/payrolls/compensation/export"
                                    importUrl="/hris/payrolls/compensation/import"
                                />
                                {!isPayrollVoid && (
                                    <Button
                                        type="button"
                                        size="icon-sm"
                                        variant="outline"
                                        aria-label="Hapus Batch"
                                        title="Hapus Batch"
                                        disabled={
                                            isPayrollReleased ||
                                            Boolean(
                                                run.is_locked && !run.is_locked_by_me,
                                            )
                                        }
                                        className="border-destructive/30 text-destructive hover:bg-destructive/10 hover:text-destructive disabled:opacity-50"
                                        onClick={() => setDeleteBatchDialogOpen(true)}
                                    >
                                        <Trash2 className="size-3.5" />
                                    </Button>
                                )}
                            </div>
                        )}
                    </CardHeader>
                    <CardContent>
                        <div className="flex flex-wrap items-center gap-2">
                            {run &&
                                type === 'regular' &&
                                !isPayrollReleased &&
                                !run.is_locked && (
                                    <Button
                                        variant="outline"
                                        disabled={generateForm.processing}
                                        onClick={() =>
                                            router.post(
                                                generatePayroll.url(),
                                                {
                                                    period: run.period,
                                                    run_id: run.id,
                                                    batch_purpose:
                                                        run.batch_purpose,
                                                    service_fee_total:
                                                        run.service_fee_total,
                                                },
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Hitung Ulang Batch
                                    </Button>
                                )}
                            {run &&
                                type === 'regular' &&
                                !isPayrollReleased &&
                                !run.is_locked && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            addResignedForm.reset();
                                            setAddResignedDialogOpen(true);
                                        }}
                                        className="gap-1.5"
                                    >
                                        <UserPlus className="size-4" />
                                        Tambah Karyawan Resign
                                    </Button>
                                )}
                            {type === 'regular' ? (
                                <>
                                    {isPayrollVoid ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled
                                            className="border-red-300 bg-red-50 whitespace-nowrap text-red-800"
                                        >
                                            <Ban className="size-4" />
                                            Payroll Void
                                        </Button>
                                    ) : isPayrollReleased ? (
                                        <>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                disabled
                                                className="border-emerald-300 bg-emerald-50 whitespace-nowrap text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                            >
                                                <CheckCircle2 className="size-4" />
                                                Payroll Telah Dirilis
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="destructive"
                                                onClick={() => {
                                                    if (!run) return;
                                                    if (
                                                        window.confirm(
                                                            `Set Void payroll ${run.code}? Payroll yang di-void tidak dapat dirilis ulang.`,
                                                        )
                                                    ) {
                                                        router.post(
                                                            `/hris/payrolls/${run.id}/void`,
                                                            {},
                                                            { preserveScroll: true },
                                                        );
                                                    }
                                                }}
                                            >
                                                <Ban className="size-4" />
                                                Set Void
                                            </Button>
                                        </>
                                    ) : (
                                        run &&
                                        (run.is_locked ? (
                                            <>
                                                <Button
                                                    type="button"
                                                    variant="default"
                                                    onClick={() =>
                                                        setReleaseDialogOpen(
                                                            true,
                                                        )
                                                    }
                                                    disabled={
                                                        isReleaseSubmitting ||
                                                        Boolean(
                                                            run.is_locked &&
                                                            !run.is_locked_by_me,
                                                        )
                                                    }
                                                    className="bg-emerald-600 whitespace-nowrap text-white shadow-sm hover:bg-emerald-700"
                                                    title="Rilis payroll agar karyawan dapat mengakses payslip di HSS"
                                                >
                                                    <Send className="size-4" />
                                                    Release Payroll
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant={
                                                        run.is_locked_by_me
                                                            ? 'outline'
                                                            : 'destructive'
                                                    }
                                                    onClick={() =>
                                                        setUnlockDialogOpen(
                                                            true,
                                                        )
                                                    }
                                                    disabled={isLockSubmitting}
                                                    className="whitespace-nowrap"
                                                >
                                                    <Unlock className="size-4" />
                                                    {run.is_locked_by_me
                                                        ? 'Unlock Payroll (Saya)'
                                                        : `Unlock Payroll (${run.locked_by_name ?? 'Admin'})`}
                                                </Button>
                                            </>
                                        ) : (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={handleLock}
                                                disabled={isLockSubmitting}
                                                className="whitespace-nowrap"
                                            >
                                                <Lock className="size-4" />
                                                Lock Payroll
                                            </Button>
                                        ))
                                    )}

                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={handleSendPayslips}
                                        disabled={
                                            !run ||
                                            !isPayrollReleased ||
                                            items.length === 0 ||
                                            sendingPayslips
                                        }
                                        className="whitespace-nowrap"
                                        title="Kirim payslip ke email seluruh karyawan"
                                    >
                                        <Mail className="size-4" />
                                        {sendingPayslips
                                            ? 'Masuk queue...'
                                            : 'Share Payslip'}
                                    </Button>
                                </>
                            ) : (
                                <>
                                    {isPayrollVoid ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled
                                            className="border-red-300 bg-red-50 whitespace-nowrap text-red-800"
                                        >
                                            <Ban className="size-4" />
                                            Payroll Void
                                        </Button>
                                    ) : isPayrollReleased ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled
                                            className="border-emerald-300 bg-emerald-50 whitespace-nowrap text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                        >
                                            <CheckCircle2 className="size-4" />
                                            THR Telah Dirilis
                                        </Button>
                                    ) : (
                                        run &&
                                        (run.is_locked ? (
                                            <>
                                                <Button
                                                    type="button"
                                                    variant="default"
                                                    onClick={() =>
                                                        setReleaseDialogOpen(
                                                            true,
                                                        )
                                                    }
                                                    disabled={
                                                        isReleaseSubmitting ||
                                                        Boolean(
                                                            run.is_locked &&
                                                            !run.is_locked_by_me,
                                                        )
                                                    }
                                                    className="bg-emerald-600 whitespace-nowrap text-white shadow-sm hover:bg-emerald-700"
                                                    title="Rilis THR agar karyawan dapat mengakses payslip di HSS"
                                                >
                                                    <Send className="size-4" />
                                                    Release THR
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant={
                                                        run.is_locked_by_me
                                                            ? 'outline'
                                                            : 'destructive'
                                                    }
                                                    onClick={() =>
                                                        setUnlockDialogOpen(
                                                            true,
                                                        )
                                                    }
                                                    disabled={isLockSubmitting}
                                                    className="whitespace-nowrap"
                                                >
                                                    <Unlock className="size-4" />
                                                    {run.is_locked_by_me
                                                        ? 'Unlock THR (Saya)'
                                                        : `Unlock THR (${run.locked_by_name ?? 'Admin'})`}
                                                </Button>
                                            </>
                                        ) : (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={handleLock}
                                                disabled={isLockSubmitting}
                                                className="whitespace-nowrap"
                                            >
                                                <Lock className="size-4" />
                                                Lock THR
                                            </Button>
                                        ))
                                    )}
                                </>
                            )}
                        </div>
                    </CardContent>
                </Card>

                {type === 'regular' && run && isPayrollDraft && (
                    <Card
                        className={
                            payrollReadiness.status === 'ready'
                                ? 'border-emerald-200 bg-emerald-50/60'
                                : payrollReadiness.status === 'error'
                                  ? 'border-red-200 bg-red-50/60'
                                  : 'border-amber-200 bg-amber-50/60'
                        }
                    >
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center gap-2 text-base">
                                {payrollReadiness.status === 'ready' ? (
                                    <CheckCircle2 className="size-4 text-emerald-700" />
                                ) : (
                                    <AlertTriangle className="size-4 text-amber-700" />
                                )}
                                Checklist sebelum payroll dirilis
                            </CardTitle>
                            <CardDescription>
                                {payrollReadiness.warning_count === 0 &&
                                payrollReadiness.error_count === 0
                                    ? 'Payroll siap dirilis ke karyawan.'
                                    : `${payrollReadiness.warning_count} warning dan ${payrollReadiness.error_count} error ditemukan. Warning tidak memblokir perilisan.`}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="grid gap-3 md:grid-cols-3">
                                {payrollReadiness.checks.map((check) => {
                                    const CardWrapper = check.action_url
                                        ? Link
                                        : 'div';
                                    const wrapperProps = check.action_url
                                        ? {
                                              href: check.action_url,
                                              className:
                                                  'group flex flex-col justify-between rounded-lg border border-white/80 bg-white/80 p-3.5 shadow-sm transition hover:border-slate-300 hover:bg-white hover:shadow',
                                          }
                                        : {
                                              className:
                                                  'flex flex-col justify-between rounded-lg border border-white/80 bg-white/80 p-3.5 shadow-sm',
                                          };

                                    return (
                                        <CardWrapper
                                            key={check.key}
                                            {...(wrapperProps as any)}
                                        >
                                            <div className="flex items-start gap-2.5">
                                                {check.complete ? (
                                                    <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-700" />
                                                ) : (
                                                    <AlertTriangle
                                                        className={`mt-0.5 size-4 shrink-0 ${
                                                            check.severity ===
                                                            'error'
                                                                ? 'text-red-700'
                                                                : 'text-amber-700'
                                                        }`}
                                                    />
                                                )}
                                                <div className="min-w-0 flex-1">
                                                    <div className="flex items-center justify-between gap-1">
                                                        <p className="text-sm font-semibold text-slate-950">
                                                            {check.label}
                                                        </p>
                                                        {check.action_url && (
                                                            <ArrowUpRight className="size-3.5 shrink-0 text-muted-foreground opacity-60 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:opacity-100" />
                                                        )}
                                                    </div>
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        {check.description}
                                                    </p>
                                                </div>
                                            </div>
                                        </CardWrapper>
                                    );
                                })}
                            </div>
                        </CardContent>
                    </Card>
                )}

                {type === 'thr' ? (
                    <div className="grid gap-4 md:grid-cols-2">
                        <Card
                            className="group gap-2 py-3 transition hover:border-slate-300 hover:shadow-sm"
                            asChild
                        >
                            <a href="#payroll-table" className="cursor-pointer">
                                <CardHeader className="px-4 pb-0">
                                    <div className="flex items-center justify-between text-muted-foreground">
                                        <CardDescription>
                                            Total Karyawan THR
                                        </CardDescription>
                                        <ArrowUpRight className="size-4 opacity-0 transition group-hover:opacity-100" />
                                    </div>
                                    <CardTitle className="text-2xl">
                                        {totals.employees}
                                    </CardTitle>
                                </CardHeader>
                            </a>
                        </Card>
                        <Card
                            className="group gap-2 py-3 transition hover:border-slate-300 hover:shadow-sm"
                            asChild
                        >
                            <a href="#payroll-table" className="cursor-pointer">
                                <CardHeader className="px-4 pb-0">
                                    <div className="flex items-center justify-between text-muted-foreground">
                                        <CardDescription>
                                            Total THR
                                        </CardDescription>
                                        <ArrowUpRight className="size-4 opacity-0 transition group-hover:opacity-100" />
                                    </div>
                                    <CardTitle className="text-2xl">
                                        {formatCurrency(totals.thr)}
                                    </CardTitle>
                                </CardHeader>
                            </a>
                        </Card>
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                        <Card
                            className="group gap-2 py-3 transition hover:border-slate-300 hover:shadow-sm"
                            asChild
                        >
                            <Link
                                href="/hris/employees"
                                className="cursor-pointer"
                            >
                                <CardHeader className="px-4 pb-0">
                                    <div className="flex items-center justify-between text-muted-foreground">
                                        <CardDescription>
                                            Jumlah Karyawan
                                        </CardDescription>
                                        <ArrowUpRight className="size-4 opacity-0 transition group-hover:opacity-100" />
                                    </div>
                                    <CardTitle className="text-2xl">
                                        {totals.employees}
                                    </CardTitle>
                                </CardHeader>
                            </Link>
                        </Card>
                        <Card
                            className="group gap-2 py-3 transition hover:border-slate-300 hover:shadow-sm"
                            asChild
                        >
                            <a href="#payroll-table" className="cursor-pointer">
                                <CardHeader className="px-4 pb-0">
                                    <div className="flex items-center justify-between text-muted-foreground">
                                        <CardDescription>
                                            Total Bruto
                                        </CardDescription>
                                        <ArrowUpRight className="size-4 opacity-0 transition group-hover:opacity-100" />
                                    </div>
                                    <CardTitle className="text-2xl">
                                        {formatCurrency(totals.gross)}
                                    </CardTitle>
                                </CardHeader>
                            </a>
                        </Card>
                        <Card
                            className="group gap-2 py-3 transition hover:border-slate-300 hover:shadow-sm"
                            asChild
                        >
                            <Link
                                href="/hris/overtimes"
                                className="cursor-pointer"
                            >
                                <CardHeader className="px-4 pb-0">
                                    <div className="flex items-center justify-between text-muted-foreground">
                                        <CardDescription>
                                            Total Lembur
                                        </CardDescription>
                                        <ArrowUpRight className="size-4 opacity-0 transition group-hover:opacity-100" />
                                    </div>
                                    <CardTitle className="text-2xl">
                                        {formatCurrency(totals.overtime)}
                                    </CardTitle>
                                </CardHeader>
                            </Link>
                        </Card>
                        <Card
                            className="group gap-2 py-3 transition hover:border-slate-300 hover:shadow-sm"
                            asChild
                        >
                            <a href="#payroll-table" className="cursor-pointer">
                                <CardHeader className="px-4 pb-0">
                                    <div className="flex items-center justify-between text-muted-foreground">
                                        <CardDescription>
                                            Total Potongan
                                        </CardDescription>
                                        <ArrowUpRight className="size-4 opacity-0 transition group-hover:opacity-100" />
                                    </div>
                                    <CardTitle className="text-2xl">
                                        {formatCurrency(totals.deductions)}
                                    </CardTitle>
                                </CardHeader>
                            </a>
                        </Card>
                        <Card
                            className="group gap-2 py-3 transition hover:border-slate-300 hover:shadow-sm"
                            asChild
                        >
                            <a href="#payroll-table" className="cursor-pointer">
                                <CardHeader className="px-4 pb-0">
                                    <div className="flex items-center justify-between text-muted-foreground">
                                        <CardDescription>
                                            Total Take Home Pay
                                        </CardDescription>
                                        <ArrowUpRight className="size-4 opacity-0 transition group-hover:opacity-100" />
                                    </div>
                                    <CardTitle className="text-2xl">
                                        {formatCurrency(totals.net)}
                                    </CardTitle>
                                </CardHeader>
                            </a>
                        </Card>
                    </div>
                )}

                <Card id="payroll-table">
                    <CardHeader>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <CardTitle className="flex flex-wrap items-center gap-2">
                                <span>
                                    {type === 'thr'
                                        ? `Preview THR ${periodState}`
                                        : `Preview Payroll ${periodState}`}
                                </span>
                                {run?.period_start && run?.period_end && (
                                    <Badge
                                        variant="outline"
                                        className="text-xs font-normal"
                                    >
                                        Periode: {run.period_start} s/d{' '}
                                        {run.period_end}
                                    </Badge>
                                )}
                                {run && (
                                    <Badge
                                        variant={
                                            isPayrollReleased
                                                ? 'default'
                                                : 'outline'
                                        }
                                        className={
                                            isPayrollReleased
                                                ? 'gap-1 bg-emerald-600 px-2.5 py-0.5 text-xs font-semibold text-white hover:bg-emerald-700'
                                                : 'gap-1 border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
                                        }
                                    >
                                        {isPayrollVoid ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled
                                            className="border-red-300 bg-red-50 whitespace-nowrap text-red-800"
                                        >
                                            <Ban className="size-4" />
                                            Payroll Void
                                        </Button>
                                    ) : isPayrollReleased ? (
                                            <>
                                                <CheckCircle2 className="size-3.5" />
                                                Status: Release
                                            </>
                                        ) : (
                                            <>
                                                <FileText className="size-3.5" />
                                                Status: Draft
                                            </>
                                        )}
                                    </Badge>
                                )}
                                {run && isPayrollDraft && (
                                    <Badge
                                        variant={
                                            run.is_locked
                                                ? run.is_locked_by_me
                                                    ? 'secondary'
                                                    : 'destructive'
                                                : 'outline'
                                        }
                                        className="gap-1 px-2.5 py-0.5 text-xs"
                                    >
                                        {run.is_locked ? (
                                            <>
                                                <Lock className="size-3.5" />
                                                {run.is_locked_by_me
                                                    ? 'Terkunci (Lock)'
                                                    : `Di-lock oleh ${run.locked_by_name ?? 'Admin'}`}
                                            </>
                                        ) : (
                                            <>
                                                <Unlock className="size-3.5" />
                                                Terbuka (Unlocked)
                                            </>
                                        )}
                                    </Badge>
                                )}
                                {run &&
                                    type === 'regular' &&
                                    items.length > 0 &&
                                    (() => {
                                        const alphaEmployeesCount =
                                            items.filter(
                                                (it) =>
                                                    Boolean(it.has_alpha) ||
                                                    Number(it.alpha_days ?? 0) >
                                                        0,
                                            ).length;
                                        const alphaTotalDays = items.reduce(
                                            (sum, it) =>
                                                sum +
                                                Number(it.alpha_days ?? 0),
                                            0,
                                        );

                                        return (
                                            <Badge
                                                variant={
                                                    alphaEmployeesCount > 0
                                                        ? 'destructive'
                                                        : 'secondary'
                                                }
                                                className="px-2.5 py-0.5 text-xs"
                                            >
                                                {alphaEmployeesCount > 0
                                                    ? `Cek Alpha: ${alphaEmployeesCount} karyawan (${alphaTotalDays} hari Alpha)`
                                                    : 'Cek Alpha: 0 karyawan Alpha'}
                                            </Badge>
                                        );
                                    })()}
                            </CardTitle>
                            {run &&
                                type === 'regular' &&
                                !isPayrollReleased &&
                                !run.is_locked && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => {
                                            addResignedForm.reset();
                                            setAddResignedDialogOpen(true);
                                        }}
                                        className="gap-1.5"
                                    >
                                        <UserPlus className="size-4" />
                                        Tambah Karyawan Resign
                                    </Button>
                                )}
                        </div>
                        <CardDescription>
                            {run?.generated_at
                                ? isPayrollReleased
                                    ? `Status: Release • Dirilis ${formatDeviceDateTime(run.released_at ?? run.saved_at)} • Generated ${formatDeviceDateTime(run.generated_at)}`
                                    : `Status: Draft • Generated pada ${formatDeviceDateTime(run.generated_at)} • Belum dirilis ke karyawan`
                                : type === 'thr'
                                  ? 'Belum ada data THR untuk periode ini. Klik "Generate THR".'
                                  : 'Belum ada data payroll untuk periode ini. Klik "Generate Payroll".'}
                        </CardDescription>
                        {run &&
                            subCompanyState !== '__all' &&
                            run.unfiltered_employees_count != null && (
                                <CardDescription>
                                    Filter sub-company aktif: {totals.employees}{' '}
                                    dari {run.unfiltered_employees_count}{' '}
                                    karyawan payroll. Total seluruh payroll:{' '}
                                    {formatCurrency(
                                        run.unfiltered_total_net_salary ?? 0,
                                    )}
                                </CardDescription>
                            )}
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {!isPayrollReleased && selectedItemIds.length > 0 && (
                            <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-destructive/20 bg-destructive/5 px-4 py-2.5">
                                <div className="text-sm font-medium text-destructive">
                                    {selectedItemIds.length} staf dipilih
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setSelectedItemIds([])}
                                        className="h-8 text-xs"
                                    >
                                        Batal Pilih
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        disabled={
                                            Boolean(
                                                run?.is_locked &&
                                                !run?.is_locked_by_me,
                                            ) || isBulkDeletingStaff
                                        }
                                        onClick={() =>
                                            setBulkDeleteStaffOpen(true)
                                        }
                                        className="h-8 gap-1.5 text-xs font-semibold"
                                    >
                                        <Trash2 className="size-3.5" />
                                        Keluarkan {selectedItemIds.length} Staff
                                        dari Payroll
                                    </Button>
                                </div>
                            </div>
                        )}
                        {(() => {
                            const overpaymentItems = items.filter(
                                (item) =>
                                    Number(
                                        item.calculation_basis
                                            ?.tax_overpayment ?? 0,
                                    ) > 0,
                            );
                            if (overpaymentItems.length === 0) return null;
                            const totalOverpayment = overpaymentItems.reduce(
                                (sum, item) =>
                                    sum +
                                    Number(
                                        item.calculation_basis
                                            ?.tax_overpayment ?? 0,
                                    ),
                                0,
                            );
                            return (
                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2.5 text-xs text-sky-900 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-100">
                                    <div className="flex items-start gap-2">
                                        <Info className="mt-0.5 size-4 shrink-0 text-sky-600 dark:text-sky-400" />
                                        <div>
                                            <p className="font-semibold">
                                                Terdapat kelebihan bayar PPh 21
                                                (Gross-Up / Net) pada{' '}
                                                {overpaymentItems.length}{' '}
                                                karyawan sejumlah Rp{' '}
                                                {totalOverpayment.toLocaleString(
                                                    'id-ID',
                                                )}
                                            </p>
                                            <p className="text-[11px] text-sky-800/90 dark:text-sky-200/80">
                                                Tidak dicairkan otomatis ke gaji
                                                karyawan karena pajak ditanggung
                                                perusahaan.
                                            </p>
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="h-7 border-sky-300 bg-white text-xs text-sky-900 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-100"
                                        onClick={() =>
                                            setTaxOverpaymentDialogOpen(true)
                                        }
                                    >
                                        Lihat Detail
                                    </Button>
                                </div>
                            );
                        })()}
                        <div className="overflow-x-auto">
                            {type === 'thr' ? (
                                <table className="w-full min-w-[1100px] text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            {!isPayrollReleased && (
                                                <th className="w-10 px-3 py-2">
                                                    <Checkbox
                                                        checked={
                                                            allItemsSelected
                                                        }
                                                        onCheckedChange={
                                                            toggleSelectAllItems
                                                        }
                                                        aria-label="Pilih semua staff"
                                                    />
                                                </th>
                                            )}
                                            <th className="w-32 min-w-[120px] px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'employee_code',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    ID
                                                    {sortKey ===
                                                    'employee_code' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="sticky left-0 z-20 w-64 min-w-[220px] bg-background px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('employee')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Karyawan
                                                    {sortKey === 'employee' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="w-40 min-w-[140px] px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('division')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Divisi
                                                    {sortKey === 'division' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="w-56 min-w-[190px] px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('dates')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Tanggal
                                                    {sortKey === 'dates' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('bank')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Rekening Bank
                                                    {sortKey === 'bank' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'base_salary',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Gaji Pokok
                                                    {sortKey ===
                                                    'base_salary' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'thr_months_of_service',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Masa Kerja
                                                    {sortKey ===
                                                    'thr_months_of_service' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('thr_amount')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    THR
                                                    {sortKey ===
                                                    'thr_amount' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2 text-right">
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {sortedItems.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={
                                                        isPayrollReleased
                                                            ? 9
                                                            : 10
                                                    }
                                                    className="px-3 py-10 text-center"
                                                >
                                                    <div className="flex flex-col items-center justify-center gap-2">
                                                        <CalendarDays className="size-8 text-muted-foreground/50" />
                                                        <p className="font-medium text-foreground">
                                                            Belum ada data THR
                                                            di periode{' '}
                                                            {formatPeriodMonthYear(
                                                                periodState,
                                                            )}{' '}
                                                            ({periodState})
                                                        </p>
                                                        <p className="max-w-sm text-xs text-muted-foreground">
                                                            Buat batch THR baru
                                                            untuk periode ini
                                                            atau lihat periode
                                                            yang sudah ada
                                                            sebelumnya.
                                                        </p>
                                                        <div className="mt-2 flex flex-wrap items-center justify-center gap-2">
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={
                                                                    handleOpenViewPeriods
                                                                }
                                                                className="gap-1.5"
                                                            >
                                                                <CalendarDays className="size-3.5" />
                                                                Lihat Periode
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                disabled={
                                                                    isLocked
                                                                }
                                                                onClick={() =>
                                                                    handleOpenGenerate()
                                                                }
                                                                className="gap-1.5"
                                                            >
                                                                <Calculator className="size-3.5" />
                                                                Generate THR
                                                                Sekarang
                                                            </Button>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        )}
                                        {sortedItems.map((item) => {
                                            const empCode =
                                                item.employee_code ||
                                                parseEmployeeLabel(
                                                    item.employee_label,
                                                ).code;
                                            const empName =
                                                item.employee_name ||
                                                parseEmployeeLabel(
                                                    item.employee_label,
                                                ).name;
                                            const statusBadge =
                                                getEmploymentBadgeLabel(
                                                    item.employment_status,
                                                    item.employment_type,
                                                );

                                            return (
                                                <tr
                                                    key={item.id}
                                                    className="border-b align-top"
                                                >
                                                    {!isPayrollReleased && (
                                                        <td className="w-10 px-3 py-3">
                                                            <Checkbox
                                                                checked={selectedItemIds.includes(
                                                                    item.id,
                                                                )}
                                                                onCheckedChange={() =>
                                                                    toggleSelectItem(
                                                                        item.id,
                                                                    )
                                                                }
                                                                aria-label={`Pilih ${empName}`}
                                                            />
                                                        </td>
                                                    )}
                                                    <td className="w-32 min-w-[120px] px-3 py-3 font-mono text-xs text-muted-foreground">
                                                        {empCode}
                                                    </td>
                                                    <td className="sticky left-0 z-10 w-64 min-w-[220px] bg-background px-3 py-3 font-medium">
                                                        <p className="text-sm font-medium">
                                                            {empName}
                                                        </p>
                                                    </td>
                                                    <td className="w-40 min-w-[140px] px-3 py-3 text-xs">
                                                        {item.division_name ||
                                                            '-'}
                                                    </td>
                                                    <td className="w-56 min-w-[190px] px-3 py-3 text-xs">
                                                        <div>
                                                            <span className="text-muted-foreground">
                                                                Join:{' '}
                                                            </span>
                                                            <span>
                                                                {item.hire_date ||
                                                                    '-'}
                                                            </span>
                                                        </div>
                                                        {statusBadge && (
                                                            <div className="text-[11px] text-muted-foreground">
                                                                ({statusBadge})
                                                            </div>
                                                        )}
                                                        {item.offboarded_at && (
                                                            <div className="text-[11px] font-medium text-red-600">
                                                                Resign:{' '}
                                                                {
                                                                    item.offboarded_at
                                                                }
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 text-xs">
                                                        {item.bank_name ? (
                                                            <div>
                                                                <p className="font-medium text-foreground">
                                                                    {
                                                                        item.bank_name
                                                                    }
                                                                </p>
                                                                <p className="font-mono text-muted-foreground">
                                                                    {
                                                                        item.account_number
                                                                    }
                                                                </p>
                                                                {item.account_holder_name && (
                                                                    <p className="text-[11px] text-muted-foreground">
                                                                        a.n{' '}
                                                                        {
                                                                            item.account_holder_name
                                                                        }
                                                                    </p>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {formatCurrency(
                                                            item.base_salary,
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {item.thr_months_of_service !=
                                                        null
                                                            ? `${item.thr_months_of_service} bulan`
                                                            : '-'}
                                                    </td>
                                                    <td className="px-3 py-3 font-semibold">
                                                        <span className="inline-flex items-center gap-1">
                                                            <Sparkles className="size-4 text-emerald-600" />
                                                            {formatCurrency(
                                                                item.thr_amount ??
                                                                    null,
                                                            )}
                                                        </span>
                                                    </td>
                                                    <td className="px-3 py-3 text-right">
                                                        {!isPayrollReleased ? (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    setDeletingItem(
                                                                        item,
                                                                    )
                                                                }
                                                                disabled={
                                                                    isPayrollReleased ||
                                                                    Boolean(
                                                                        run?.is_locked &&
                                                                        !run?.is_locked_by_me,
                                                                    )
                                                                }
                                                                className="whitespace-nowrap text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                                title="Keluarkan karyawan dari batch THR ini"
                                                            >
                                                                <Trash2 className="size-4" />
                                                                Keluarkan
                                                            </Button>
                                                        ) : (
                                                            <span className="text-xs text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            ) : (
                                <table className="w-full min-w-[1800px] text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            {!isPayrollReleased && (
                                                <th className="w-10 px-3 py-2">
                                                    <Checkbox
                                                        checked={
                                                            allItemsSelected
                                                        }
                                                        onCheckedChange={
                                                            toggleSelectAllItems
                                                        }
                                                        aria-label="Pilih semua staff"
                                                    />
                                                </th>
                                            )}
                                            <th className="w-32 min-w-[120px] px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'employee_code',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    ID
                                                    {sortKey ===
                                                    'employee_code' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="sticky left-0 z-20 w-64 min-w-[220px] bg-background px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('employee')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Karyawan
                                                    {sortKey === 'employee' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="w-40 min-w-[140px] px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('division')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Divisi
                                                    {sortKey === 'division' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="w-56 min-w-[190px] px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('dates')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Tanggal
                                                    {sortKey === 'dates' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('bank')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Rekening Bank
                                                    {sortKey === 'bank' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="min-w-[170px] px-3 py-2">
                                                <div className="flex flex-col items-start gap-0.5">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            handleSort(
                                                                'valid_attendance_days',
                                                            )
                                                        }
                                                        className="inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-foreground"
                                                    >
                                                        Kehadiran Valid
                                                        {sortKey ===
                                                        'valid_attendance_days' ? (
                                                            sortOrder ===
                                                            'asc' ? (
                                                                <ArrowUp className="size-3.5" />
                                                            ) : (
                                                                <ArrowDown className="size-3.5" />
                                                            )
                                                        ) : (
                                                            <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                        )}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            handleSort(
                                                                'alpha_days',
                                                            )
                                                        }
                                                        className="inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground hover:text-foreground"
                                                    >
                                                        Cek Alpha
                                                        {sortKey ===
                                                        'alpha_days' ? (
                                                            sortOrder ===
                                                            'asc' ? (
                                                                <ArrowUp className="size-3" />
                                                            ) : (
                                                                <ArrowDown className="size-3" />
                                                            )
                                                        ) : null}
                                                    </button>
                                                </div>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'base_salary',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Gaji Pokok
                                                    {sortKey ===
                                                    'base_salary' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'fixed_allowances_total',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-foreground"
                                                >
                                                    Tunjangan Tetap
                                                    {sortKey ===
                                                        'fixed_allowances_total' ||
                                                    sortKey ===
                                                        'allowances_total' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'variable_allowances_total',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-foreground"
                                                >
                                                    Tunjangan Tidak Tetap
                                                    {sortKey ===
                                                    'variable_allowances_total' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'overtime_pay',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Lembur
                                                    {sortKey ===
                                                    'overtime_pay' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'bonus_total',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Bonus
                                                    {sortKey ===
                                                    'bonus_total' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'total_allowances',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-foreground"
                                                >
                                                    Total Tunjangan
                                                    {sortKey ===
                                                    'total_allowances' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('pph21_rate')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    PPh21
                                                    {sortKey ===
                                                    'pph21_rate' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('bpjs')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    BPJS (Info)
                                                    {sortKey === 'bpjs' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'kasbon_deduction',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Kasbon
                                                    {sortKey ===
                                                    'kasbon_deduction' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'late_deduction',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-foreground"
                                                >
                                                    Denda Keterlambatan
                                                    {sortKey ===
                                                    'late_deduction' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'attendance_deduction',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-foreground"
                                                >
                                                    Potongan Kehadiran
                                                    {sortKey ===
                                                    'attendance_deduction' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'unpaid_leave_deduction',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Cuti Tanpa Gaji
                                                    {sortKey ===
                                                    'unpaid_leave_deduction' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'manual_deduction_total',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Potongan Lainnya
                                                    {sortKey ===
                                                    'manual_deduction_total' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort(
                                                            'deductions_total',
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Total Potongan
                                                    {sortKey ===
                                                    'deductions_total' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleSort('net_salary')
                                                    }
                                                    className="inline-flex items-center gap-1 font-semibold hover:text-foreground"
                                                >
                                                    Take Home Pay
                                                    {sortKey ===
                                                    'net_salary' ? (
                                                        sortOrder === 'asc' ? (
                                                            <ArrowUp className="size-3.5" />
                                                        ) : (
                                                            <ArrowDown className="size-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="size-3.5 text-muted-foreground/60" />
                                                    )}
                                                </button>
                                            </th>
                                            <th className="px-3 py-2 text-right">
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {sortedItems.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={
                                                        isPayrollReleased
                                                            ? 23
                                                            : 24
                                                    }
                                                    className="px-3 py-10 text-center"
                                                >
                                                    <div className="flex flex-col items-center justify-center gap-2">
                                                        <CalendarDays className="size-8 text-muted-foreground/50" />
                                                        <p className="font-medium text-foreground">
                                                            Belum ada data
                                                            payroll di periode{' '}
                                                            {formatPeriodMonthYear(
                                                                periodState,
                                                            )}{' '}
                                                            ({periodState})
                                                        </p>
                                                        <p className="max-w-sm text-xs text-muted-foreground">
                                                            Buat batch payroll
                                                            baru untuk periode
                                                            ini atau lihat
                                                            periode yang sudah
                                                            ada sebelumnya.
                                                        </p>
                                                        <div className="mt-2 flex flex-wrap items-center justify-center gap-2">
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={
                                                                    handleOpenViewPeriods
                                                                }
                                                                className="gap-1.5"
                                                            >
                                                                <CalendarDays className="size-3.5" />
                                                                Lihat Periode
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                disabled={
                                                                    isLocked
                                                                }
                                                                onClick={() =>
                                                                    handleOpenGenerate()
                                                                }
                                                                className="gap-1.5"
                                                            >
                                                                <Calculator className="size-3.5" />
                                                                Generate Payroll
                                                                Sekarang
                                                            </Button>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        )}
                                        {sortedItems.map((item) => {
                                            const empCode =
                                                item.employee_code ||
                                                parseEmployeeLabel(
                                                    item.employee_label,
                                                ).code;
                                            const empName =
                                                item.employee_name ||
                                                parseEmployeeLabel(
                                                    item.employee_label,
                                                ).name;
                                            const totalBpjsEmp = Number(
                                                item.bpjs_total_employee ?? 0,
                                            );
                                            const totalBpjsComp = Number(
                                                item.bpjs_total_company ?? 0,
                                            );
                                            const statusBadge =
                                                getEmploymentBadgeLabel(
                                                    item.employment_status,
                                                    item.employment_type,
                                                );
                                            const lateDeduction =
                                                getLateDeduction(item);
                                            const attendanceDeduction =
                                                getAttendanceDeduction(item);
                                            const fixedAllowancesTotal =
                                                getFixedAllowancesTotal(item);
                                            const variableAllowancesTotal =
                                                getVariableAllowancesTotal(
                                                    item,
                                                );
                                            const bonusTotal =
                                                getBonusTotal(item);
                                            const totalTunjangan =
                                                getTotalTunjangan(item);

                                            return (
                                                <tr
                                                    key={item.id}
                                                    className="border-b align-top"
                                                >
                                                    {!isPayrollReleased && (
                                                        <td className="w-10 px-3 py-3">
                                                            <Checkbox
                                                                checked={selectedItemIds.includes(
                                                                    item.id,
                                                                )}
                                                                onCheckedChange={() =>
                                                                    toggleSelectItem(
                                                                        item.id,
                                                                    )
                                                                }
                                                                aria-label={`Pilih ${empName}`}
                                                            />
                                                        </td>
                                                    )}
                                                    <td className="w-32 min-w-[120px] px-3 py-3 font-mono text-xs text-muted-foreground">
                                                        {empCode}
                                                    </td>
                                                    <td className="sticky left-0 z-10 w-64 min-w-[220px] bg-background px-3 py-3 font-medium">
                                                        <p className="text-sm font-medium">
                                                            {empName}
                                                        </p>
                                                    </td>
                                                    <td className="w-40 min-w-[140px] px-3 py-3 text-xs">
                                                        {item.division_name ||
                                                            '-'}
                                                    </td>
                                                    <td className="w-56 min-w-[190px] px-3 py-3 text-xs">
                                                        <div>
                                                            <span className="text-muted-foreground">
                                                                Join:{' '}
                                                            </span>
                                                            <span>
                                                                {item.hire_date ||
                                                                    '-'}
                                                            </span>
                                                        </div>
                                                        {statusBadge && (
                                                            <div className="text-[11px] text-muted-foreground">
                                                                ({statusBadge})
                                                            </div>
                                                        )}
                                                        {item.offboarded_at && (
                                                            <div className="text-[11px] font-medium text-red-600">
                                                                Resign:{' '}
                                                                {
                                                                    item.offboarded_at
                                                                }
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 text-xs">
                                                        {item.bank_name ? (
                                                            <div>
                                                                <p className="font-medium text-foreground">
                                                                    {
                                                                        item.bank_name
                                                                    }
                                                                </p>
                                                                <p className="font-mono text-muted-foreground">
                                                                    {
                                                                        item.account_number
                                                                    }
                                                                </p>
                                                                {item.account_holder_name && (
                                                                    <p className="text-[11px] text-muted-foreground">
                                                                        a.n{' '}
                                                                        {
                                                                            item.account_holder_name
                                                                        }
                                                                    </p>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 text-xs whitespace-nowrap">
                                                        {item.valid_attendance_days !=
                                                        null ? (
                                                            <div className="space-y-1">
                                                                <div className="flex items-center gap-1.5">
                                                                    <span className="font-semibold text-foreground">
                                                                        {
                                                                            item.valid_attendance_days
                                                                        }{' '}
                                                                        hari
                                                                    </span>
                                                                    {item.expected_working_days !=
                                                                        null && (
                                                                        <span className="text-[11px] text-muted-foreground">
                                                                            /{' '}
                                                                            {
                                                                                item.expected_working_days
                                                                            }{' '}
                                                                            hr
                                                                            kerja
                                                                        </span>
                                                                    )}
                                                                </div>
                                                                <div className="flex flex-wrap items-center gap-1">
                                                                    {item.has_alpha ||
                                                                    Number(
                                                                        item.alpha_days ??
                                                                            0,
                                                                    ) > 0 ? (
                                                                        <Badge
                                                                            variant="destructive"
                                                                            className="px-1.5 py-0 text-[10px]"
                                                                            title={
                                                                                item
                                                                                    .alpha_dates
                                                                                    ?.length
                                                                                    ? `Tanggal Alpha: ${item.alpha_dates.join(', ')}`
                                                                                    : 'Ada kehadiran Alpha'
                                                                            }
                                                                        >
                                                                            Ada
                                                                            Alpha{' '}
                                                                            (
                                                                            {
                                                                                item.alpha_days
                                                                            }{' '}
                                                                            hr)
                                                                        </Badge>
                                                                    ) : (
                                                                        <Badge
                                                                            variant="outline"
                                                                            className="border-emerald-200 bg-emerald-50 px-1.5 py-0 text-[10px] text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                                        >
                                                                            Tidak
                                                                            Ada
                                                                            Alpha
                                                                        </Badge>
                                                                    )}
                                                                    {Number(
                                                                        item.leave_days ??
                                                                            0,
                                                                    ) > 0 && (
                                                                        <span className="text-[10px] text-muted-foreground">
                                                                            •{' '}
                                                                            {
                                                                                item.leave_days
                                                                            }{' '}
                                                                            cuti
                                                                        </span>
                                                                    )}
                                                                    {item.is_whitelisted && (
                                                                        <span className="text-[10px] text-muted-foreground">
                                                                            •
                                                                            Whitelist
                                                                        </span>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <p className="font-medium">
                                                            {formatCurrency(
                                                                item.base_salary,
                                                            )}
                                                        </p>
                                                        {item.is_prorated && (
                                                            <div className="mt-1 space-y-0.5">
                                                                {item.unprorated_base_salary !=
                                                                    null && (
                                                                    <p className="text-xs text-muted-foreground">
                                                                        Pokok:{' '}
                                                                        {formatCurrency(
                                                                            item.unprorated_base_salary,
                                                                        )}
                                                                    </p>
                                                                )}
                                                                <Badge
                                                                    variant="outline"
                                                                    className="text-[10px]"
                                                                >
                                                                    Prorata{' '}
                                                                    {
                                                                        item.proration_payable_days
                                                                    }
                                                                    /
                                                                    {
                                                                        item.proration_working_days
                                                                    }{' '}
                                                                    hari
                                                                </Badge>
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <p className="font-medium">
                                                            {formatCurrency(
                                                                fixedAllowancesTotal,
                                                            )}
                                                        </p>
                                                        {Object.keys(
                                                            item.allowance_breakdown ??
                                                                {},
                                                        ).length > 0 && (
                                                            <div className="mt-0.5 space-y-0.5 text-[11px] text-muted-foreground">
                                                                {Object.entries(
                                                                    item.allowance_breakdown ??
                                                                        {},
                                                                )
                                                                    .slice(0, 4)
                                                                    .map(
                                                                        ([
                                                                            name,
                                                                            amt,
                                                                        ]) => {
                                                                            const dailyInfo =
                                                                                item
                                                                                    .daily_allowance_details?.[
                                                                                    name
                                                                                ] ??
                                                                                item
                                                                                    .calculation_basis
                                                                                    ?.daily_allowance_details?.[
                                                                                    name
                                                                                ];

                                                                            return (
                                                                                <div
                                                                                    key={
                                                                                        name
                                                                                    }
                                                                                    className="max-w-[190px]"
                                                                                    title={
                                                                                        dailyInfo
                                                                                            ? `${name}: ${dailyInfo.valid_days} hari valid × ${formatCurrency(dailyInfo.daily_amount)}${dailyInfo.is_prorated ? ' (prorata)' : ''} = ${formatCurrency(amt)}`
                                                                                            : `${name}: ${formatCurrency(amt)}`
                                                                                    }
                                                                                >
                                                                                    <div className="truncate">
                                                                                        {
                                                                                            name
                                                                                        }

                                                                                        :{' '}
                                                                                        {formatCurrency(
                                                                                            amt,
                                                                                        )}
                                                                                    </div>
                                                                                    {dailyInfo && (
                                                                                        <div className="truncate text-[10px] text-emerald-700 dark:text-emerald-400">
                                                                                            Harian:{' '}
                                                                                            {
                                                                                                dailyInfo.valid_days
                                                                                            }{' '}
                                                                                            hr
                                                                                            ×{' '}
                                                                                            {formatCurrency(
                                                                                                dailyInfo.daily_amount,
                                                                                            )}
                                                                                            {dailyInfo.is_prorated
                                                                                                ? ' (prorata)'
                                                                                                : ''}
                                                                                        </div>
                                                                                    )}
                                                                                </div>
                                                                            );
                                                                        },
                                                                    )}
                                                                {Object.keys(
                                                                    item.allowance_breakdown ??
                                                                        {},
                                                                ).length >
                                                                    4 && (
                                                                    <div>
                                                                        +
                                                                        {Object.keys(
                                                                            item.allowance_breakdown ??
                                                                                {},
                                                                        )
                                                                            .length -
                                                                            4}{' '}
                                                                        lainnya
                                                                    </div>
                                                                )}
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {variableAllowancesTotal >
                                                        0 ? (
                                                            <div>
                                                                <p className="font-medium">
                                                                    {formatCurrency(
                                                                        variableAllowancesTotal,
                                                                    )}
                                                                </p>
                                                                {Object.keys(
                                                                    item.variable_allowance_breakdown ??
                                                                        {},
                                                                ).length >
                                                                    0 && (
                                                                    <div className="mt-0.5 space-y-0.5 text-[11px] text-muted-foreground">
                                                                        {Object.entries(
                                                                            item.variable_allowance_breakdown ??
                                                                                {},
                                                                        )
                                                                            .slice(
                                                                                0,
                                                                                2,
                                                                            )
                                                                            .map(
                                                                                ([
                                                                                    name,
                                                                                    amt,
                                                                                ]) => (
                                                                                    <div
                                                                                        key={
                                                                                            name
                                                                                        }
                                                                                        className="max-w-[140px] truncate"
                                                                                        title={`${name}: ${formatCurrency(amt)}`}
                                                                                    >
                                                                                        {
                                                                                            name
                                                                                        }

                                                                                        :{' '}
                                                                                        {formatCurrency(
                                                                                            amt,
                                                                                        )}
                                                                                    </div>
                                                                                ),
                                                                            )}
                                                                        {Object.keys(
                                                                            item.variable_allowance_breakdown ??
                                                                                {},
                                                                        )
                                                                            .length >
                                                                            2 && (
                                                                            <div>
                                                                                +
                                                                                {Object.keys(
                                                                                    item.variable_allowance_breakdown ??
                                                                                        {},
                                                                                )
                                                                                    .length -
                                                                                    2}{' '}
                                                                                lainnya
                                                                            </div>
                                                                        )}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {Number(
                                                            item.overtime_pay ??
                                                                0,
                                                        ) > 0 ? (
                                                            <div>
                                                                <p className="font-medium">
                                                                    {formatCurrency(
                                                                        item.overtime_pay,
                                                                    )}
                                                                </p>
                                                                {Number(
                                                                    item.overtime_hours ??
                                                                        0,
                                                                ) > 0 && (
                                                                    <p className="text-[11px] text-muted-foreground">
                                                                        {Number(
                                                                            item.overtime_hours,
                                                                        )}{' '}
                                                                        jam
                                                                    </p>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {bonusTotal > 0 ? (
                                                            <div>
                                                                <p className="font-medium">
                                                                    {formatCurrency(
                                                                        bonusTotal,
                                                                    )}
                                                                </p>
                                                                {Object.keys(
                                                                    item.bonus_breakdown ??
                                                                        {},
                                                                ).length >
                                                                    0 && (
                                                                    <div className="mt-0.5 space-y-0.5 text-[11px] text-muted-foreground">
                                                                        {Object.entries(
                                                                            item.bonus_breakdown ??
                                                                                {},
                                                                        )
                                                                            .slice(
                                                                                0,
                                                                                2,
                                                                            )
                                                                            .map(
                                                                                ([
                                                                                    name,
                                                                                    amt,
                                                                                ]) => (
                                                                                    <div
                                                                                        key={
                                                                                            name
                                                                                        }
                                                                                        className="max-w-[140px] truncate"
                                                                                        title={`${name}: ${formatCurrency(amt)}`}
                                                                                    >
                                                                                        {
                                                                                            name
                                                                                        }

                                                                                        :{' '}
                                                                                        {formatCurrency(
                                                                                            amt,
                                                                                        )}
                                                                                    </div>
                                                                                ),
                                                                            )}
                                                                        {Object.keys(
                                                                            item.bonus_breakdown ??
                                                                                {},
                                                                        )
                                                                            .length >
                                                                            2 && (
                                                                            <div>
                                                                                +
                                                                                {Object.keys(
                                                                                    item.bonus_breakdown ??
                                                                                        {},
                                                                                )
                                                                                    .length -
                                                                                    2}{' '}
                                                                                lainnya
                                                                            </div>
                                                                        )}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <p className="font-semibold text-foreground">
                                                            {formatCurrency(
                                                                totalTunjangan,
                                                            )}
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <p className="font-medium">
                                                            {formatCurrency(
                                                                Number(
                                                                    item.pph21_deduction ??
                                                                        0,
                                                                ) > 0
                                                                    ? Number(
                                                                          item.pph21_deduction,
                                                                      )
                                                                    : Number(
                                                                            item.pph21_company_borne ??
                                                                                0,
                                                                        ) > 0
                                                                      ? Number(
                                                                            item.pph21_company_borne,
                                                                        )
                                                                      : Number(
                                                                              item.pph21_allowance ??
                                                                                  0,
                                                                          ) > 0
                                                                        ? Number(
                                                                              item.pph21_allowance,
                                                                          )
                                                                        : Number(
                                                                              item.pph21_rate ??
                                                                                  0,
                                                                          ),
                                                            )}
                                                        </p>
                                                        <span className="text-xs text-muted-foreground">
                                                            {pph21Label(
                                                                item.pph21_method,
                                                            )}
                                                            {[
                                                                'ter_bulanan',
                                                                'ter_bulanan_net',
                                                                'ter_bulanan_gross_up',
                                                            ].includes(
                                                                item.pph21_method ??
                                                                    '',
                                                            ) &&
                                                            Number(
                                                                item.pph21_rate ??
                                                                    0,
                                                            ) > 0
                                                                ? ` (${Number(item.pph21_rate)}%)`
                                                                : ''}
                                                        </span>
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {totalBpjsEmp > 0 ||
                                                        totalBpjsComp > 0 ? (
                                                            <div className="space-y-0.5 text-xs">
                                                                <p className="font-medium text-foreground">
                                                                    {formatCurrency(
                                                                        totalBpjsEmp +
                                                                            totalBpjsComp,
                                                                    )}
                                                                </p>
                                                                <p className="text-[11px] text-muted-foreground">
                                                                    Karyawan:{' '}
                                                                    {formatCurrency(
                                                                        totalBpjsEmp,
                                                                    )}
                                                                </p>
                                                                <p className="text-[11px] text-muted-foreground">
                                                                    Perusahaan:{' '}
                                                                    {formatCurrency(
                                                                        totalBpjsComp,
                                                                    )}
                                                                </p>
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {formatCurrency(
                                                            item.kasbon_deduction,
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 whitespace-nowrap">
                                                        <div className="flex items-center gap-1.5">
                                                            <span
                                                                className={
                                                                    lateDeduction >
                                                                    0
                                                                        ? 'font-medium text-destructive'
                                                                        : 'text-muted-foreground'
                                                                }
                                                            >
                                                                {formatCurrency(
                                                                    lateDeduction,
                                                                )}
                                                            </span>
                                                            {lateDeduction >
                                                                0 && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        setDendaModalItem(
                                                                            item,
                                                                        )
                                                                    }
                                                                    className="inline-flex size-6 items-center justify-center rounded text-blue-500 transition-colors hover:bg-blue-50 hover:text-blue-700 dark:hover:bg-blue-950/50"
                                                                    title="Lihat rincian & kelola denda keterlambatan"
                                                                    aria-label="Lihat rincian denda keterlambatan"
                                                                >
                                                                    <Info className="size-3.5" />
                                                                </button>
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td className="px-3 py-3 whitespace-nowrap">
                                                        <div className="flex items-center gap-1.5">
                                                            <span
                                                                className={
                                                                    attendanceDeduction >
                                                                    0
                                                                        ? 'font-medium text-destructive'
                                                                        : 'text-muted-foreground'
                                                                }
                                                            >
                                                                {formatCurrency(
                                                                    attendanceDeduction,
                                                                )}
                                                            </span>
                                                            {attendanceDeduction >
                                                                0 && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        setDendaModalItem(
                                                                            item,
                                                                        )
                                                                    }
                                                                    className="inline-flex size-6 items-center justify-center rounded text-blue-500 transition-colors hover:bg-blue-50 hover:text-blue-700 dark:hover:bg-blue-950/50"
                                                                    title="Lihat rincian & kelola potongan kehadiran"
                                                                    aria-label="Lihat rincian potongan kehadiran"
                                                                >
                                                                    <Info className="size-3.5" />
                                                                </button>
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {formatCurrency(
                                                            item.unpaid_leave_deduction,
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {Number(
                                                            item.manual_deduction_total ??
                                                                0,
                                                        ) > 0 ? (
                                                            <div>
                                                                <p className="font-medium">
                                                                    {formatCurrency(
                                                                        item.manual_deduction_total ??
                                                                            null,
                                                                    )}
                                                                </p>
                                                                {item.manual_deduction_breakdown &&
                                                                    Object.keys(
                                                                        item.manual_deduction_breakdown,
                                                                    ).length >
                                                                        0 && (
                                                                        <div className="space-y-0.5 text-[11px] text-muted-foreground">
                                                                            {Object.entries(
                                                                                item.manual_deduction_breakdown,
                                                                            ).map(
                                                                                ([
                                                                                    name,
                                                                                    amount,
                                                                                ]) => (
                                                                                    <div
                                                                                        key={
                                                                                            name
                                                                                        }
                                                                                    >
                                                                                        •{' '}
                                                                                        {
                                                                                            name
                                                                                        }

                                                                                        :{' '}
                                                                                        {formatCurrency(
                                                                                            amount,
                                                                                        )}
                                                                                    </div>
                                                                                ),
                                                                            )}
                                                                        </div>
                                                                    )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">
                                                                -
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        {formatCurrency(
                                                            item.deductions_total,
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3 font-semibold">
                                                        <span className="inline-flex items-center gap-1">
                                                            <Sparkles className="size-4 text-emerald-600" />
                                                            {formatCurrency(
                                                                item.net_salary,
                                                            )}
                                                        </span>
                                                    </td>
                                                    <td className="px-3 py-3 text-right">
                                                        <div className="flex justify-end gap-2">
                                                            {isPayrollReleased &&
                                                                run && (
                                                                    <Button
                                                                        size="sm"
                                                                        variant="outline"
                                                                        className="whitespace-nowrap"
                                                                        asChild
                                                                    >
                                                                        <a
                                                                            href={`/hris/payrolls/${run.id}/items/${item.id}/download-payslip`}
                                                                            title="Download slip gaji PDF"
                                                                        >
                                                                            <Download className="size-4" />
                                                                            Download
                                                                            Slip
                                                                        </a>
                                                                    </Button>
                                                                )}
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    startEditItem(
                                                                        item,
                                                                    )
                                                                }
                                                                disabled={
                                                                    isPayrollReleased ||
                                                                    Boolean(
                                                                        run?.is_locked &&
                                                                        !run?.is_locked_by_me,
                                                                    )
                                                                }
                                                                className="whitespace-nowrap"
                                                            >
                                                                <Pencil className="size-4" />
                                                                Edit
                                                            </Button>
                                                            {!isPayrollReleased && (
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() =>
                                                                        setDeletingItem(
                                                                            item,
                                                                        )
                                                                    }
                                                                    disabled={
                                                                        isPayrollReleased ||
                                                                        Boolean(
                                                                            run?.is_locked &&
                                                                            !run?.is_locked_by_me,
                                                                        )
                                                                    }
                                                                    className="whitespace-nowrap text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                                    title="Keluarkan karyawan dari payroll ini"
                                                                >
                                                                    <Trash2 className="size-4" />
                                                                    Keluarkan
                                                                </Button>
                                                            )}
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    handleSendPayslip(
                                                                        item,
                                                                    )
                                                                }
                                                                disabled={
                                                                    !isPayrollReleased ||
                                                                    !item.can_send_payslip ||
                                                                    sendingPayslipItemIds.includes(
                                                                        item.id,
                                                                    )
                                                                }
                                                                className="whitespace-nowrap"
                                                                title="Kirim payslip ke email karyawan"
                                                            >
                                                                <Mail className="size-4" />
                                                                {sendingPayslipItemIds.includes(
                                                                    item.id,
                                                                )
                                                                    ? 'Queue...'
                                                                    : 'Share Payslip'}
                                                            </Button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Dialog
                open={generateDialogOpen}
                onOpenChange={setGenerateDialogOpen}
            >
                <DialogContent className="max-h-[92dvh] overflow-y-auto sm:max-w-4xl xl:max-w-5xl">
                    <DialogHeader>
                        <DialogTitle>
                            {type === 'thr'
                                ? 'Generate THR'
                                : 'Generate Payroll'}
                        </DialogTitle>
                        <DialogDescription>
                            {type === 'thr'
                                ? 'Generate Tunjangan Hari Raya berdasarkan tanggal referensi masa kerja.'
                                : 'Pilih periode dan karyawan untuk membuat draft payroll.'}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-5">
                        <div className="grid items-start gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="period">Periode</Label>
                                <MonthYearPicker
                                    id="period"
                                    value={periodState}
                                    onChange={(nextPeriod) => {
                                        const nextRange = getPeriodDateRange(
                                            nextPeriod,
                                            payrollSettings?.payroll_cutoff_day,
                                            payrollSettings?.payroll_period_start_day,
                                            workingDaysCutoffOptions,
                                        );
                                        const nextIds =
                                            selectablePayrollEmployeeIds(
                                                filterPayrollEmployees(
                                                    employeeOptions,
                                                    employeeFilters,
                                                ),
                                                generateForm.data.batch_purpose,
                                                nextPeriod === period,
                                            );
                                        setPeriodState(nextPeriod);
                                        generateForm.setData((prev) => ({
                                            ...prev,
                                            period: nextPeriod,
                                            period_start:
                                                nextRange?.start ?? '',
                                            period_end: nextRange?.end ?? '',
                                            selected_employee_ids: nextIds,
                                        }));
                                    }}
                                />
                                {(() => {
                                    const defaultRange = getPeriodDateRange(
                                        periodState,
                                        payrollSettings?.payroll_cutoff_day,
                                        payrollSettings?.payroll_period_start_day,
                                        workingDaysCutoffOptions,
                                    );
                                    const cutoffMeta = describeCutoffDay(
                                        payrollSettings?.payroll_cutoff_day,
                                        payrollSettings?.payroll_period_start_day,
                                        workingDaysCutoffOptions,
                                    );
                                    const startValue =
                                        generateForm.data.period_start;
                                    const endValue =
                                        generateForm.data.period_end;
                                    const isCustomOverride = Boolean(
                                        defaultRange &&
                                        (startValue !== defaultRange.start ||
                                            endValue !== defaultRange.end),
                                    );
                                    const totalDays =
                                        startValue && endValue
                                            ? Math.round(
                                                  (new Date(
                                                      `${endValue}T00:00:00Z`,
                                                  ).getTime() -
                                                      new Date(
                                                          `${startValue}T00:00:00Z`,
                                                      ).getTime()) /
                                                      86_400_000,
                                              ) + 1
                                            : (defaultRange?.days ?? null);

                                    return (
                                        <div className="space-y-1.5 rounded-lg border bg-muted/30 p-2.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-[11px] font-medium text-muted-foreground">
                                                    Rentang Cut-off (
                                                    {cutoffMeta.shortLabel})
                                                </span>
                                                {isCustomOverride &&
                                                    defaultRange && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                generateForm.setData(
                                                                    (prev) => ({
                                                                        ...prev,
                                                                        period_start:
                                                                            defaultRange.start,
                                                                        period_end:
                                                                            defaultRange.end,
                                                                    }),
                                                                )
                                                            }
                                                            className="text-[11px] font-medium text-primary hover:underline"
                                                        >
                                                            Reset ke default
                                                        </button>
                                                    )}
                                            </div>
                                            <div className="grid grid-cols-2 gap-2">
                                                <div>
                                                    <Label
                                                        htmlFor="generate-period-start"
                                                        className="text-[10px] text-muted-foreground"
                                                    >
                                                        Tanggal Mulai
                                                    </Label>
                                                    <Input
                                                        id="generate-period-start"
                                                        type="date"
                                                        value={startValue}
                                                        onChange={(event) =>
                                                            generateForm.setData(
                                                                'period_start',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-8 text-xs"
                                                    />
                                                </div>
                                                <div>
                                                    <Label
                                                        htmlFor="generate-period-end"
                                                        className="text-[10px] text-muted-foreground"
                                                    >
                                                        Tanggal Selesai
                                                    </Label>
                                                    <Input
                                                        id="generate-period-end"
                                                        type="date"
                                                        value={endValue}
                                                        onChange={(event) =>
                                                            generateForm.setData(
                                                                'period_end',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-8 text-xs"
                                                    />
                                                </div>
                                            </div>
                                            {totalDays !== null &&
                                                totalDays > 0 && (
                                                    <p className="text-[11px] text-muted-foreground">
                                                        Total rentang:{' '}
                                                        <span className="font-semibold text-foreground">
                                                            {totalDays} hari
                                                        </span>
                                                        {isCustomOverride
                                                            ? ' (Disesuaikan manual)'
                                                            : ''}
                                                    </p>
                                                )}
                                            {(generateForm.errors
                                                .period_start ||
                                                generateForm.errors
                                                    .period_end) && (
                                                <p className="text-[11px] text-destructive">
                                                    {generateForm.errors
                                                        .period_start ||
                                                        generateForm.errors
                                                            .period_end}
                                                </p>
                                            )}
                                        </div>
                                    );
                                })()}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="generate-sub-company">
                                    Sub-company
                                </Label>
                                <Select
                                    value={subCompanyState}
                                    onValueChange={(value) => {
                                        setSubCompanyState(value);
                                        autoSelectEmployees({
                                            subCompany: value,
                                        });
                                    }}
                                >
                                    <SelectTrigger id="generate-sub-company">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__all">
                                            Semua karyawan
                                        </SelectItem>
                                        {subCompanies.map((company) => (
                                            <SelectItem
                                                key={company.id}
                                                value={String(company.id)}
                                            >
                                                {company.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {type === 'thr' ? (
                            <div className="grid gap-2">
                                <Label htmlFor="reference_date">
                                    Tanggal Referensi THR
                                </Label>
                                <Input
                                    id="reference_date"
                                    type="date"
                                    value={thrForm.data.reference_date}
                                    onChange={(event) =>
                                        thrForm.setData(
                                            'reference_date',
                                            event.target.value,
                                        )
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Tanggal ini digunakan menghitung masa kerja
                                    karyawan.
                                </p>
                            </div>
                        ) : null}

                        {type === 'regular' ? (
                            <div className="grid items-start gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="generate-batch-purpose">
                                        Jenis pembayaran
                                    </Label>
                                    <Select
                                        value={generateForm.data.batch_purpose}
                                        onValueChange={(value) => {
                                            generateForm.setData(
                                                'batch_purpose',
                                                value,
                                            );
                                            autoSelectEmployees({}, value);
                                        }}
                                    >
                                        <SelectTrigger id="generate-batch-purpose">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="regular">
                                                Reguler
                                            </SelectItem>
                                            <SelectItem value="additional">
                                                Tambahan
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p className="text-xs text-muted-foreground">
                                        {generateForm.data.batch_purpose ===
                                        'additional'
                                            ? 'Komponen dimulai dari nol. Isi hanya pembayaran tambahan pada draft yang dibuat.'
                                            : 'Gaji dan potongan dihitung untuk karyawan pilihan yang belum menerima gaji reguler.'}
                                    </p>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="generate-employee-scope">
                                        Cakupan Generate
                                    </Label>
                                    <Select
                                        value={generateForm.data.employee_scope}
                                        onValueChange={(value) => {
                                            generateForm.setData(
                                                'employee_scope',
                                                value,
                                            );
                                            autoSelectEmployees({
                                                scope: value,
                                            });
                                        }}
                                    >
                                        <SelectTrigger id="generate-employee-scope">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">
                                                Semua karyawan
                                            </SelectItem>
                                            <SelectItem value="parent_only">
                                                Perusahaan parent saja
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p className="text-xs text-muted-foreground">
                                        Pilihan parent saja hanya membuat
                                        payroll untuk karyawan internal, tanpa
                                        karyawan yang berada di sub-company.
                                    </p>
                                </div>
                            </div>
                        ) : null}

                        {type === 'regular' &&
                        generateForm.data.batch_purpose !== 'additional' ? (
                            <details className="group rounded-md border">
                                <summary className="flex min-h-11 cursor-pointer list-none flex-wrap items-center gap-2 rounded-md px-4 py-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                                    <span className="font-medium">
                                        <span className="group-open:hidden">
                                            Tampilkan Service Fee
                                        </span>
                                        <span className="hidden group-open:inline">
                                            Sembunyikan Service Fee
                                        </span>
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {Number(
                                            generateForm.data.service_fee_total,
                                        ) > 0
                                            ? `Rp ${formatThousandDigits(generateForm.data.service_fee_total)}`
                                            : 'Opsional'}
                                    </span>
                                    <ChevronDown
                                        aria-hidden="true"
                                        className="ml-auto size-4 shrink-0 text-muted-foreground group-open:rotate-180"
                                    />
                                </summary>
                                <div className="border-t p-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="service_fee_total">
                                            Total Service Fee
                                        </Label>
                                        <Input
                                            id="service_fee_total"
                                            type="text"
                                            inputMode="numeric"
                                            value={formatThousandDigits(
                                                generateForm.data
                                                    .service_fee_total,
                                            )}
                                            onChange={(event) =>
                                                generateForm.setData(
                                                    'service_fee_total',
                                                    normalizeDigitInput(
                                                        event.target.value,
                                                    ),
                                                )
                                            }
                                            placeholder="Contoh: 10.000.000"
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            Opsional. Nominal dibagikan
                                            proporsional kepada staf dengan poin
                                            Service Fee lebih dari 0 dan dicatat
                                            sebagai bonus payroll.
                                        </p>
                                    </div>
                                    <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                        {employeeOptions
                                            .filter(
                                                (employee) =>
                                                    Number(
                                                        employee.service_fee_points,
                                                    ) > 0,
                                            )
                                            .map((employee) => (
                                                <span key={employee.id}>
                                                    {employee.label}:{' '}
                                                    {
                                                        employee.service_fee_points
                                                    }{' '}
                                                    poin
                                                </span>
                                            ))}
                                    </div>
                                </div>
                            </details>
                        ) : null}

                        {type === 'regular' ? (
                            <div className="grid gap-3 pt-1">
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b pb-2">
                                    <div>
                                        <Label className="text-sm font-semibold text-foreground">
                                            Pilih Karyawan untuk Diproses
                                        </Label>
                                        <p className="text-xs text-muted-foreground">
                                            Filter karyawan di tabel kiri dan
                                            masukkan ke tabel kanan untuk
                                            dihitung gajinya.
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="h-7 gap-1.5 border-primary/30 text-xs text-primary hover:bg-primary/5"
                                            onClick={handleResetToDefault}
                                            title="Kembalikan pilihan ke karyawan Aktif dan Resign Prorata"
                                        >
                                            <RotateCcw className="size-3" />
                                            Reset ke Default
                                        </Button>
                                    </div>
                                </div>

                                {/* 2-Column Card Tables */}
                                <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                                    {/* Kolom Kiri: Karyawan Tersedia */}
                                    <Card className="flex flex-col border shadow-sm">
                                        <CardHeader className="space-y-2 border-b bg-muted/20 p-3 pb-2.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <div className="flex items-center gap-1.5">
                                                    <Users className="size-3.5 text-primary" />
                                                    <CardTitle className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                                        Karyawan Tersedia
                                                    </CardTitle>
                                                    <Badge
                                                        variant="secondary"
                                                        className="h-4.5 px-1.5 text-[11px] font-normal"
                                                    >
                                                        {
                                                            filteredAvailableEmployees.length
                                                        }
                                                    </Badge>
                                                </div>
                                                {filteredAvailableEmployees.some(
                                                    (e) =>
                                                        !generateForm.data.selected_employee_ids.includes(
                                                            e.id,
                                                        ) &&
                                                        !(
                                                            generateForm.data
                                                                .batch_purpose ===
                                                                'regular' &&
                                                            periodState ===
                                                                period &&
                                                            e.regular_paid
                                                        ),
                                                ) && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        className="h-6 gap-1 px-1.5 text-[11px] text-primary hover:text-primary"
                                                        onClick={
                                                            handleAddAllFiltered
                                                        }
                                                    >
                                                        <ArrowRight className="size-3" />
                                                        Pindahkan Semua
                                                    </Button>
                                                )}
                                            </div>

                                            <div className="flex flex-col gap-2 sm:flex-row">
                                                <div className="w-full shrink-0 sm:w-44">
                                                    <Select
                                                        value={
                                                            employeeStatusFilter
                                                        }
                                                        onValueChange={(
                                                            val: PayrollEmployeeFilters['status'],
                                                        ) => {
                                                            setEmployeeStatusFilter(
                                                                val,
                                                            );
                                                        }}
                                                    >
                                                        <SelectTrigger className="h-8 text-xs">
                                                            <SelectValue />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem
                                                                value="default"
                                                                className="text-xs font-medium"
                                                            >
                                                                Default (Aktif
                                                                &amp; Resign)
                                                            </SelectItem>
                                                            <SelectItem
                                                                value="all"
                                                                className="text-xs"
                                                            >
                                                                Semua Data
                                                            </SelectItem>
                                                            <SelectItem
                                                                value="active"
                                                                className="text-xs"
                                                            >
                                                                Aktif
                                                            </SelectItem>
                                                            <SelectItem
                                                                value="resigned"
                                                                className="text-xs"
                                                            >
                                                                Resign (Ada
                                                                Prorata)
                                                            </SelectItem>
                                                            <SelectItem
                                                                value="inactive"
                                                                className="text-xs"
                                                            >
                                                                Nonaktif (Tanpa
                                                                Gaji)
                                                            </SelectItem>
                                                        </SelectContent>
                                                    </Select>
                                                </div>
                                                <div className="relative flex-1">
                                                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-3 -translate-y-1/2 text-muted-foreground" />
                                                    <Input
                                                        placeholder="Cari nama atau NIK..."
                                                        value={
                                                            availableSearchInput
                                                        }
                                                        onChange={(e) =>
                                                            setAvailableSearchInput(
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="h-8 pr-6 pl-7.5 text-xs"
                                                    />
                                                    {availableSearchInput && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                setAvailableSearchInput(
                                                                    '',
                                                                )
                                                            }
                                                            className="absolute top-1/2 right-2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                                        >
                                                            <X className="size-3" />
                                                        </button>
                                                    )}
                                                </div>
                                            </div>
                                        </CardHeader>

                                        <div className="h-72 divide-y overflow-y-auto text-xs">
                                            {filteredAvailableEmployees.length ===
                                            0 ? (
                                                <div className="p-8 text-center text-muted-foreground">
                                                    Tidak ada karyawan yang
                                                    sesuai filter.
                                                </div>
                                            ) : (
                                                filteredAvailableEmployees.map(
                                                    (emp) => {
                                                        const isSelected =
                                                            generateForm.data.selected_employee_ids.includes(
                                                                emp.id,
                                                            );
                                                        const isPaid =
                                                            generateForm.data
                                                                .batch_purpose ===
                                                                'regular' &&
                                                            periodState ===
                                                                period &&
                                                            Boolean(
                                                                emp.regular_paid,
                                                            );

                                                        return (
                                                            <div
                                                                key={emp.id}
                                                                className={`flex items-center justify-between p-2.5 transition-all duration-300 ${
                                                                    isSelected
                                                                        ? 'bg-muted/30 opacity-70'
                                                                        : 'hover:bg-muted/15'
                                                                }`}
                                                            >
                                                                <div className="min-w-0 pr-2">
                                                                    <div className="truncate font-medium text-foreground">
                                                                        {
                                                                            emp.label
                                                                        }
                                                                    </div>
                                                                    <div className="mt-0.5 flex items-center gap-1.5 text-[11px] text-muted-foreground">
                                                                        <span>
                                                                            {
                                                                                emp.sub_company_label
                                                                            }
                                                                        </span>
                                                                        <span>
                                                                            •
                                                                        </span>
                                                                        {renderStatusBadge(
                                                                            emp.payroll_status,
                                                                        )}
                                                                        {isPaid && (
                                                                            <span className="text-[10px] font-medium text-amber-600">
                                                                                (Sudah
                                                                                dirilis)
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                </div>
                                                                <div className="shrink-0">
                                                                    {isSelected ? (
                                                                        <Badge
                                                                            variant="secondary"
                                                                            className="h-6 animate-in gap-1 px-2 text-[10px] font-normal text-muted-foreground duration-200 fade-in-0 zoom-in-95"
                                                                        >
                                                                            <Check className="size-3 text-emerald-600" />
                                                                            Dipilih
                                                                        </Badge>
                                                                    ) : (
                                                                        <Button
                                                                            type="button"
                                                                            variant="outline"
                                                                            size="sm"
                                                                            disabled={
                                                                                isPaid
                                                                            }
                                                                            onClick={() =>
                                                                                handleAddEmployee(
                                                                                    emp.id,
                                                                                )
                                                                            }
                                                                            className="h-6 gap-1 px-2 text-[11px] transition-all hover:border-primary hover:text-primary active:scale-95"
                                                                            title={
                                                                                isPaid
                                                                                    ? 'Sudah dirilis reguler'
                                                                                    : 'Masukkan ke daftar payroll'
                                                                            }
                                                                        >
                                                                            <Plus className="size-3" />
                                                                            Pilih
                                                                        </Button>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        );
                                                    },
                                                )
                                            )}
                                        </div>
                                    </Card>

                                    {/* Kolom Kanan: Karyawan Diproses */}
                                    <Card className="flex flex-col border shadow-sm">
                                        <CardHeader className="space-y-2 border-b bg-muted/20 p-3 pb-2.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <div className="flex items-center gap-1.5">
                                                    <CheckCircle2 className="size-3.5 text-emerald-600" />
                                                    <CardTitle className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                                        Diproses Payroll
                                                    </CardTitle>
                                                    <Badge
                                                        variant="default"
                                                        className="h-4.5 px-1.5 text-[11px] font-normal"
                                                    >
                                                        {
                                                            selectedEmployeesList.length
                                                        }
                                                    </Badge>
                                                </div>
                                                {selectedEmployeesList.length >
                                                    0 && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        className="h-6 gap-1 px-1.5 text-[11px] text-destructive hover:text-destructive"
                                                        onClick={
                                                            handleClearSelected
                                                        }
                                                    >
                                                        <Trash2 className="size-3" />
                                                        Kosongkan
                                                    </Button>
                                                )}
                                            </div>

                                            <div className="relative">
                                                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-3 -translate-y-1/2 text-muted-foreground" />
                                                <Input
                                                    placeholder="Cari dalam daftar dipilih..."
                                                    value={selectedSearchInput}
                                                    onChange={(e) =>
                                                        setSelectedSearchInput(
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="h-8 pr-6 pl-7.5 text-xs"
                                                />
                                                {selectedSearchInput && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setSelectedSearchInput(
                                                                '',
                                                            )
                                                        }
                                                        className="absolute top-1/2 right-2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                                    >
                                                        <X className="size-3" />
                                                    </button>
                                                )}
                                            </div>
                                        </CardHeader>

                                        <div
                                            ref={selectedListContainerRef}
                                            className="h-72 divide-y overflow-y-auto text-xs"
                                        >
                                            {selectedEmployeesList.length ===
                                            0 ? (
                                                <div className="flex h-full flex-col items-center justify-center p-6 text-center text-muted-foreground">
                                                    <Users className="mb-2 size-7 text-muted-foreground/30" />
                                                    <p className="text-xs font-medium text-foreground">
                                                        Belum ada karyawan
                                                        dipilih
                                                    </p>
                                                    <p className="mt-1 max-w-[220px] text-[11px] text-muted-foreground">
                                                        Pilih karyawan dari
                                                        tabel di sebelah kiri
                                                        atau klik tombol
                                                        &quot;Reset ke
                                                        Default&quot;.
                                                    </p>
                                                </div>
                                            ) : filteredSelectedEmployees.length ===
                                              0 ? (
                                                <div className="p-8 text-center text-muted-foreground">
                                                    Tidak ada karyawan yang
                                                    cocok dengan pencarian.
                                                </div>
                                            ) : (
                                                filteredSelectedEmployees.map(
                                                    (emp) => {
                                                        const isRecentlyAdded =
                                                            recentlyAddedIds.includes(
                                                                emp.id,
                                                            );
                                                        return (
                                                            <div
                                                                key={emp.id}
                                                                className={`flex items-center justify-between p-2.5 transition-all duration-500 ${
                                                                    isRecentlyAdded
                                                                        ? 'animate-in bg-emerald-500/15 ring-1 ring-emerald-500/30 duration-300 fade-in-0 ring-inset slide-in-from-left-6 dark:bg-emerald-500/20'
                                                                        : 'hover:bg-muted/15'
                                                                }`}
                                                            >
                                                                <div className="min-w-0 pr-2">
                                                                    <div className="flex items-center gap-1.5 truncate font-medium text-foreground">
                                                                        <span>
                                                                            {
                                                                                emp.label
                                                                            }
                                                                        </span>
                                                                        {isRecentlyAdded && (
                                                                            <span className="inline-flex animate-in items-center text-[10px] font-medium text-emerald-600 duration-200 fade-in-0 zoom-in-75 dark:text-emerald-400">
                                                                                Baru
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                    <div className="mt-0.5 flex items-center gap-1.5 text-[11px] text-muted-foreground">
                                                                        <span>
                                                                            {
                                                                                emp.sub_company_label
                                                                            }
                                                                        </span>
                                                                        <span>
                                                                            •
                                                                        </span>
                                                                        {renderStatusBadge(
                                                                            emp.payroll_status,
                                                                        )}
                                                                    </div>
                                                                </div>
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        handleRemoveEmployee(
                                                                            emp.id,
                                                                        )
                                                                    }
                                                                    className="h-6 w-6 shrink-0 p-0 text-muted-foreground transition-transform hover:text-destructive active:scale-90"
                                                                    title="Keluarkan dari daftar payroll"
                                                                >
                                                                    <X className="size-3.5" />
                                                                </Button>
                                                            </div>
                                                        );
                                                    },
                                                )
                                            )}
                                        </div>
                                    </Card>
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    Karyawan di tabel kanan akan dimasukkan ke
                                    perhitungan payroll periode ini. Karyawan
                                    yang sudah menerima gaji reguler hanya dapat
                                    dipilih pada batch tambahan.
                                </p>
                            </div>
                        ) : null}

                        {Object.keys(generateForm.errors).length > 0 && (
                            <div
                                id="generate-payroll-errors"
                                role="alert"
                                className="space-y-1 rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2.5 text-sm text-destructive"
                            >
                                <p className="font-semibold">
                                    Gagal memproses generate payroll:
                                </p>
                                <ul className="list-disc space-y-0.5 pl-4 text-xs">
                                    {Object.entries(generateForm.errors).map(
                                        ([field, error]) => (
                                            <li key={field}>
                                                <span className="font-medium">
                                                    {field}:
                                                </span>{' '}
                                                {String(error)}
                                            </li>
                                        ),
                                    )}
                                </ul>
                            </div>
                        )}
                        <div className="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={applyPeriodFilter}
                            >
                                <Filter className="size-4" />
                                Lihat Preview
                            </Button>
                            <Button
                                type="button"
                                onClick={
                                    type === 'thr'
                                        ? handleGenerateTHR
                                        : handleGenerate
                                }
                                disabled={
                                    type === 'thr'
                                        ? thrForm.processing ||
                                          !thrForm.data.reference_date
                                        : generateForm.processing ||
                                          periodState === ''
                                }
                            >
                                <Calculator className="size-4" />
                                {type === 'thr'
                                    ? thrForm.processing
                                        ? 'Memproses...'
                                        : 'Generate THR'
                                    : generateForm.processing
                                      ? 'Memproses...'
                                      : 'Generate Payroll'}
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Dialog: Tidak Ada Data Tersedia */}
            <Dialog open={noDataDialogOpen} onOpenChange={setNoDataDialogOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader className="text-center sm:text-center">
                        <div className="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400">
                            <CalendarDays className="size-6" />
                        </div>
                        <DialogTitle className="text-center text-lg">
                            Tidak ada data tersedia
                        </DialogTitle>
                        <DialogDescription className="text-center text-sm">
                            {noDataPeriod
                                ? `Tidak ada data ${type === 'thr' ? 'THR' : 'payroll'} yang tersimpan untuk periode ${formatPeriodMonthYear(noDataPeriod)} (${noDataPeriod}).`
                                : `Belum ada data periode ${type === 'thr' ? 'THR' : 'payroll'} yang tersimpan di sistem.`}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-center">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setNoDataDialogOpen(false)}
                        >
                            Tutup
                        </Button>
                        <Button
                            type="button"
                            onClick={() => {
                                const target = noDataPeriod || periodState;
                                setNoDataDialogOpen(false);
                                handleOpenGenerate(target);
                            }}
                            className="gap-1.5"
                        >
                            <Calculator className="size-4" />
                            {type === 'thr'
                                ? 'Generate THR Sekarang'
                                : 'Generate Payroll Sekarang'}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Dialog: Periode yang Sudah Ada */}
            <Dialog
                open={viewPeriodsDialogOpen}
                onOpenChange={setViewPeriodsDialogOpen}
            >
                <DialogContent className="sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-lg">
                            <CalendarDays className="size-5 text-primary" />
                            Periode {type === 'thr' ? 'THR' : 'Payroll'} yang
                            Sudah Ada
                        </DialogTitle>
                        <DialogDescription>
                            Pilih periode di bawah ini untuk melihat rincian
                            batch dan penggajian.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-4 pt-1">
                        <div className="flex items-end gap-2 rounded-lg border bg-muted/40 p-3">
                            <div className="grid flex-1 gap-1.5">
                                <Label
                                    htmlFor="search-period-input"
                                    className="text-xs font-medium"
                                >
                                    Cek atau Buka Periode Tertentu
                                </Label>
                                <MonthYearPicker
                                    id="search-period-input"
                                    value={searchPeriodInput}
                                    onChange={(nextPeriod) =>
                                        setSearchPeriodInput(nextPeriod)
                                    }
                                    align="start"
                                />
                            </div>
                            <Button
                                type="button"
                                variant="secondary"
                                size="sm"
                                className="h-9"
                                onClick={() => {
                                    if (!searchPeriodInput) return;
                                    const exists = existingPeriods.some(
                                        (p) => p.period === searchPeriodInput,
                                    );
                                    if (!exists) {
                                        setViewPeriodsDialogOpen(false);
                                        setNoDataPeriod(searchPeriodInput);
                                        setNoDataDialogOpen(true);
                                    } else {
                                        setViewPeriodsDialogOpen(false);
                                        router.get(
                                            payrollsIndex.url(),
                                            {
                                                period: searchPeriodInput,
                                                type,
                                                sub_company_id:
                                                    subCompanyState === '__all'
                                                        ? undefined
                                                        : subCompanyState,
                                            },
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
                            >
                                Buka Periode
                            </Button>
                        </div>

                        <div className="max-h-80 space-y-2 overflow-y-auto pr-1">
                            {existingPeriods.map((p) => {
                                const isCurrent = p.period === period;
                                return (
                                    <div
                                        key={p.period}
                                        onClick={() => {
                                            setViewPeriodsDialogOpen(false);
                                            router.get(
                                                payrollsIndex.url(),
                                                {
                                                    period: p.period,
                                                    type,
                                                    sub_company_id:
                                                        subCompanyState ===
                                                        '__all'
                                                            ? undefined
                                                            : subCompanyState,
                                                },
                                                { preserveScroll: true },
                                            );
                                        }}
                                        className={`flex cursor-pointer items-center justify-between rounded-lg border p-3 transition hover:border-primary/50 hover:bg-muted/40 ${
                                            isCurrent
                                                ? 'border-primary/60 bg-primary/5 shadow-xs'
                                                : 'border-border'
                                        }`}
                                    >
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-semibold text-foreground">
                                                    {formatPeriodMonthYear(
                                                        p.period,
                                                    )}
                                                </span>
                                                <span className="font-mono text-xs text-muted-foreground">
                                                    ({p.period})
                                                </span>
                                                {isCurrent && (
                                                    <Badge
                                                        variant="outline"
                                                        className="border-primary/40 text-[10px] text-primary"
                                                    >
                                                        Sedang Dibuka
                                                    </Badge>
                                                )}
                                                {p.has_released ? (
                                                    <Badge className="bg-emerald-600 text-[10px] text-white">
                                                        Dirilis
                                                    </Badge>
                                                ) : (
                                                    <Badge
                                                        variant="outline"
                                                        className="border-amber-300 bg-amber-50 text-[10px] text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                                    >
                                                        Draft
                                                    </Badge>
                                                )}
                                            </div>
                                            <div className="flex flex-wrap items-center gap-x-3 text-xs text-muted-foreground">
                                                <span>
                                                    {p.batches_count} batch
                                                </span>
                                                <span>·</span>
                                                <span>
                                                    {p.total_employees} karyawan
                                                </span>
                                                <span>·</span>
                                                <span className="font-medium text-foreground">
                                                    {formatCurrency(
                                                        p.total_net_salary,
                                                    )}
                                                </span>
                                            </div>
                                        </div>
                                        <Button
                                            type="button"
                                            variant={
                                                isCurrent
                                                    ? 'secondary'
                                                    : 'outline'
                                            }
                                            size="sm"
                                        >
                                            {isCurrent ? 'Aktif' : 'Buka'}
                                        </Button>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-2 border-t pt-3">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setViewPeriodsDialogOpen(false)}
                        >
                            Tutup
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => {
                                setViewPeriodsDialogOpen(false);
                                handleOpenGenerate();
                            }}
                            className="gap-1.5"
                        >
                            <Plus className="size-4" />
                            {type === 'thr'
                                ? 'Generate THR Baru'
                                : 'Generate Payroll Baru'}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            <Dialog
                open={editingItem !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeEditItem();
                    }
                }}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>Edit Item Payroll</DialogTitle>
                        <DialogDescription>
                            Ubah nominal payroll karyawan sebelum payroll
                            disimpan. Total potongan dan take home pay dihitung
                            ulang otomatis.
                        </DialogDescription>
                    </DialogHeader>

                    {editingItem ? (
                        <div className="grid gap-4">
                            <div className="rounded-md bg-muted/50 px-3 py-2 text-sm">
                                <p className="font-medium">
                                    {editingItem.employee_label}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {editingItem.sub_company_label}
                                </p>
                            </div>

                            {editingItem.calculation_basis?.monthly &&
                            run?.batch_purpose !== 'additional' &&
                            editingItem.proration_working_days ? (
                                <div className="grid gap-2 rounded-md border p-3">
                                    <Label htmlFor="edit-payable-days">
                                        Hari kerja dibayar
                                    </Label>
                                    <div className="flex items-center gap-2">
                                        <Input
                                            id="edit-payable-days"
                                            type="number"
                                            min={0}
                                            max={
                                                editingItem.proration_working_days
                                            }
                                            value={
                                                editItemForm.data
                                                    .proration_payable_days
                                            }
                                            onChange={(event) => {
                                                const days = event.target.value;
                                                const numericDays = Number(
                                                    days || 0,
                                                );
                                                const workingDays = Number(
                                                    editingItem.proration_working_days ||
                                                        0,
                                                );

                                                const factor =
                                                    workingDays > 0
                                                        ? numericDays /
                                                          workingDays
                                                        : 1;
                                                editItemForm.setData({
                                                    ...editItemForm.data,
                                                    proration_payable_days:
                                                        days,
                                                    base_salary:
                                                        !salaryEdited &&
                                                        editingItem.calculation_basis
                                                            ? formNumber(
                                                                  editingItem
                                                                      .calculation_basis
                                                                      .base_salary *
                                                                      factor,
                                                              )
                                                            : editItemForm.data
                                                                  .base_salary,
                                                    fixed_allowances:
                                                        prorateAllowanceRows(
                                                            fixedAllowanceBasis,
                                                            monthlyAllowanceFactor(
                                                                factor,
                                                                editingItem
                                                                    .calculation_basis
                                                                    ?.monthly_allowance_absence_days ??
                                                                    0,
                                                                workingDays,
                                                            ),
                                                        ),
                                                });
                                            }}
                                            aria-describedby="edit-payable-days-help"
                                            aria-invalid={Boolean(
                                                editItemForm.errors
                                                    .proration_payable_days,
                                            )}
                                            className="w-28 tabular-nums"
                                        />
                                        <span>
                                            /{' '}
                                            {editingItem.proration_working_days}{' '}
                                            hari kerja
                                        </span>
                                    </div>
                                    <p
                                        id="edit-payable-days-help"
                                        className="text-sm text-muted-foreground"
                                    >
                                        Gaji pokok sesuai hari kerja:{' '}
                                        {formatCurrency(
                                            (editingItem.calculation_basis
                                                .base_salary *
                                                Number(
                                                    editItemForm.data
                                                        .proration_payable_days ||
                                                        0,
                                                )) /
                                                editingItem.proration_working_days,
                                        )}
                                        . Tunjangan bulanan mengikuti switch prorata masing-masing. Tabungan tidak diprorata.
                                        Jika pembilang diedit, tunjangan harian
                                        = tarif harian × jumlah hari yang
                                        diinput.
                                    </p>
                                    {editItemForm.errors
                                        .proration_payable_days && (
                                        <p className="text-xs text-destructive">
                                            {
                                                editItemForm.errors
                                                    .proration_payable_days
                                            }
                                        </p>
                                    )}
                                </div>
                            ) : null}
                            <div className="min-w-0">
                                <CompensationRowsEditor
                                    title="Tunjangan Tetap Bulanan · Nominal Dibayar"
                                    showProration
                                    onProrationChange={(index, prorate) => {
                                        const next = fixedAllowanceBasis.map((row, rowIndex) => rowIndex === index ? { ...row, prorate } : row);
                                        const factor = monthlyAllowanceFactor(Number(editItemForm.data.proration_payable_days || 0) / Number(editingItem.proration_working_days || 1), editingItem.calculation_basis?.monthly_allowance_absence_days ?? 0, Number(editingItem.proration_working_days || 0));
                                        setFixedAllowanceBasis(next);
                                        setFixedAllowancesEdited(true);
                                        editItemForm.setData('fixed_allowances', prorateAllowanceRows(next, editingItem.calculation_basis?.monthly && run?.batch_purpose !== 'additional' ? factor : 1));
                                    }}
                                    addLabel="Tambah Tunjangan Tetap"
                                    rows={editItemForm.data.fixed_allowances}
                                    onChange={(rows) => {
                                        setFixedAllowancesEdited(true);
                                        const factor =
                                            editingItem.calculation_basis
                                                ?.monthly &&
                                            run?.batch_purpose !==
                                                'additional' &&
                                            editingItem.proration_working_days
                                                ? Number(
                                                      editItemForm.data
                                                          .proration_payable_days ||
                                                          0,
                                                  ) /
                                                  editingItem.proration_working_days
                                                : 1;
                                        setFixedAllowanceBasis(
                                            allowanceRowsToBasis(
                                                rows,
                                                monthlyAllowanceFactor(
                                                    factor,
                                                    editingItem
                                                        .calculation_basis
                                                        ?.monthly_allowance_absence_days ??
                                                        0,
                                                    Number(
                                                        editingItem.proration_working_days ??
                                                            0,
                                                    ),
                                                ),
                                            ),
                                        );
                                        editItemForm.setData(
                                            'fixed_allowances',
                                            rows,
                                        );
                                    }}
                                />
                            </div>
                            {editingItem.calculation_basis?.monthly &&
                            run?.batch_purpose !== 'additional' &&
                            editingItem.proration_working_days &&
                            Number(
                                editItemForm.data.proration_payable_days || 0,
                            ) <=
                                (editingItem.calculation_basis
                                    ?.monthly_allowance_absence_days ?? 0) ? (
                                <p className="text-sm text-muted-foreground">
                                    Tunjangan dengan prorata aktif menjadi Rp0.
                                    Matikan switch untuk tunjangan yang dibayar penuh.
                                </p>
                            ) : null}

                            {(() => {
                                const isMonthlyProratable =
                                    Boolean(
                                        editingItem.calculation_basis?.monthly,
                                    ) &&
                                    run?.batch_purpose !== 'additional' &&
                                    Boolean(editingItem.proration_working_days);
                                const payableDaysNum = Number(
                                    editItemForm.data.proration_payable_days ||
                                        0,
                                );
                                const workingDaysNum = Number(
                                    editingItem.proration_working_days || 0,
                                );
                                const prorateFactor =
                                    isMonthlyProratable && workingDaysNum > 0
                                        ? payableDaysNum / workingDaysNum
                                        : 1;
                                const monthlyProratedTotal =
                                    editItemForm.data.fixed_allowances.reduce(
                                        (sum, row) =>
                                            sum +
                                            Number(
                                                String(
                                                    row.amount || '0',
                                                ).replace(/\D/g, ''),
                                            ),
                                        0,
                                    );
                                const monthlyBasisTotal =
                                    fixedAllowanceBasis.reduce(
                                        (sum, row) =>
                                            sum + Number(row.amount || 0),
                                        0,
                                    );

                                const manualDailyDays =
                                    isMonthlyProratable &&
                                    (editingItem.calculation_basis
                                        ?.daily_allowance_manual_days != null ||
                                        payableDaysNum !==
                                            Number(
                                                editingItem.proration_payable_days ??
                                                    workingDaysNum,
                                            ))
                                        ? payableDaysNum
                                        : null;
                                const baseDailyDetails =
                                    editingItem.calculation_basis
                                        ?.daily_allowance_details ??
                                    editingItem.daily_allowance_details ??
                                    {};
                                const dailyNames = new Set([
                                    ...Object.keys(baseDailyDetails),
                                    ...Object.keys(
                                        editingItem.calculation_basis
                                            ?.daily_allowances ?? {},
                                    ),
                                ]);
                                const scaledDailyList = [...dailyNames].map(
                                    (name) => {
                                        const detail = baseDailyDetails[
                                            name
                                        ] ?? {
                                            name,
                                            daily_amount: 0,
                                            valid_days: 0,
                                            total: 0,
                                        };
                                        const baseTotal = Number(
                                            editingItem.calculation_basis
                                                ?.daily_allowances?.[name] ??
                                                detail.base_total ??
                                                detail.total ??
                                                0,
                                        );
                                        const proratedTotal =
                                            Math.round(
                                                (manualDailyDays !== null
                                                    ? detail.daily_amount * manualDailyDays
                                                    : baseTotal) * 100,
                                            ) / 100;
                                        const proratedDays =
                                            manualDailyDays ??
                                            Number(detail.valid_days ?? 0);
                                        return {
                                            ...detail,
                                            valid_days: proratedDays,
                                            baseTotal,
                                            proratedTotal,
                                            proratedDays,
                                            isScaled: false,
                                        };
                                    },
                                );
                                const dailyProratedTotal =
                                    scaledDailyList.reduce(
                                        (sum, d) => sum + d.proratedTotal,
                                        0,
                                    );

                                return (
                                    <div className="space-y-3">
                                        <div
                                            aria-live="polite"
                                            className="flex flex-wrap items-center justify-between gap-2 rounded-md bg-muted/50 p-3 text-sm text-muted-foreground"
                                        >
                                            <span>
                                                Tunjangan tetap dibayar (bulanan
                                                + harian):{' '}
                                                <span className="font-semibold text-foreground">
                                                    {formatCurrency(
                                                        monthlyProratedTotal +
                                                            dailyProratedTotal,
                                                    )}
                                                </span>
                                            </span>
                                            {isMonthlyProratable &&
                                                prorateFactor < 1 &&
                                                monthlyBasisTotal > 0 && (
                                                    <span>
                                                        Basis bulanan penuh:{' '}
                                                        {formatCurrency(
                                                            monthlyBasisTotal,
                                                        )}{' '}
                                                        ({payableDaysNum}/
                                                        {workingDaysNum} hr)
                                                    </span>
                                                )}
                                        </div>

                                        {(editingItem.calculation_basis
                                            ?.monthly_allowance_absence_days ??
                                            0) > 0 && (
                                            <p className="text-sm text-muted-foreground">
                                                Tunjangan bulanan dikurangi
                                                prorata{' '}
                                                {
                                                    editingItem
                                                        .calculation_basis
                                                        ?.monthly_allowance_absence_days
                                                }{' '}
                                                hari alpha/unpaid leave.
                                            </p>
                                        )}

                                        {(editingItem.valid_attendance_days !=
                                            null ||
                                            scaledDailyList.length > 0) && (
                                            <div className="space-y-1.5 rounded-md border bg-muted/30 p-3 text-xs">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <span className="font-medium text-foreground">
                                                        Ringkasan Kehadiran &
                                                        Tunjangan Harian
                                                        (Prorata)
                                                    </span>
                                                    <span
                                                        className={
                                                            editingItem.has_alpha ||
                                                            Number(
                                                                editingItem.alpha_days ??
                                                                    0,
                                                            ) > 0
                                                                ? 'font-medium text-destructive'
                                                                : 'font-medium text-emerald-600'
                                                        }
                                                    >
                                                        {editingItem.has_alpha ||
                                                        Number(
                                                            editingItem.alpha_days ??
                                                                0,
                                                        ) > 0
                                                            ? `Ada Alpha (${editingItem.alpha_days} hari)`
                                                            : 'Tidak Ada Alpha'}
                                                    </span>
                                                </div>
                                                <p className="text-muted-foreground">
                                                    Absensi valid:{' '}
                                                    <span className="font-medium text-foreground">
                                                        {editingItem.valid_attendance_days ??
                                                            0}{' '}
                                                        hari
                                                    </span>
                                                    {editingItem.expected_working_days !=
                                                    null
                                                        ? ` dari ${editingItem.expected_working_days} hari kerja`
                                                        : ''}
                                                </p>
                                                {scaledDailyList.map(
                                                    (detail) => (
                                                        <p
                                                            key={detail.name}
                                                            className="text-muted-foreground"
                                                        >
                                                            {detail.name}:{' '}
                                                            <span className="font-medium text-foreground">
                                                                {baseDailyDetails[
                                                                    detail.name
                                                                ] ? (
                                                                    <>
                                                                        {
                                                                            detail.valid_days
                                                                        }{' '}
                                                                        hari ×{' '}
                                                                        {formatCurrency(
                                                                            detail.daily_amount,
                                                                        )}
                                                                    </>
                                                                ) : (
                                                                    <>
                                                                        Basis{' '}
                                                                        {formatCurrency(
                                                                            detail.baseTotal,
                                                                        )}
                                                                    </>
                                                                )}{' '}
                                                                ={' '}
                                                                {formatCurrency(
                                                                    detail.proratedTotal,
                                                                )}
                                                            </span>
                                                            {detail.isScaled && (
                                                                <span className="ml-1 text-[11px] text-muted-foreground">
                                                                    (Basis awal:{' '}
                                                                    {formatCurrency(
                                                                        detail.baseTotal,
                                                                    )}
                                                                    )
                                                                </span>
                                                            )}
                                                        </p>
                                                    ),
                                                )}
                                            </div>
                                        )}
                                    </div>
                                );
                            })()}
                            <div className="grid gap-3 md:grid-cols-2">
                                <PayrollEditField
                                    id="edit_base_salary"
                                    label="Gaji Pokok"
                                    value={editItemForm.data.base_salary}
                                    error={editItemForm.errors.base_salary}
                                    onChange={(value) => {
                                        setSalaryEdited(true);
                                        editItemForm.setData(
                                            'base_salary',
                                            value,
                                        );
                                    }}
                                />
                                <PayrollEditField
                                    id="edit_overtime_hours"
                                    label="Jam Lembur"
                                    currency={false}
                                    value={editItemForm.data.overtime_hours}
                                    error={editItemForm.errors.overtime_hours}
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'overtime_hours',
                                            value,
                                        )
                                    }
                                />
                                <PayrollEditField
                                    id="edit_overtime_pay"
                                    label="Upah Lembur"
                                    value={editItemForm.data.overtime_pay}
                                    error={editItemForm.errors.overtime_pay}
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'overtime_pay',
                                            value,
                                        )
                                    }
                                />
                                <PayrollEditField
                                    id="edit_pph21_rate"
                                    label={
                                        editingItem.pph21_method?.startsWith(
                                            'ter_bulanan',
                                        )
                                            ? 'Tarif TER (%)'
                                            : 'Nominal PPh21'
                                    }
                                    currency={
                                        !editingItem.pph21_method?.startsWith(
                                            'ter_bulanan',
                                        )
                                    }
                                    disabled={editingItem.pph21_method?.startsWith(
                                        'ter_bulanan',
                                    )}
                                    value={editItemForm.data.pph21_rate}
                                    error={editItemForm.errors.pph21_rate}
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'pph21_rate',
                                            value,
                                        )
                                    }
                                />
                                <PayrollEditField
                                    id="edit_pph21_allowance"
                                    label="Tunjangan PPh21"
                                    value={editItemForm.data.pph21_allowance}
                                    error={editItemForm.errors.pph21_allowance}
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'pph21_allowance',
                                            value,
                                        )
                                    }
                                />
                                <PayrollEditField
                                    id="edit_pph21_deduction"
                                    label="Potongan PPh21 (negatif = pengembalian)"
                                    allowNegative
                                    value={editItemForm.data.pph21_deduction}
                                    error={editItemForm.errors.pph21_deduction}
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'pph21_deduction',
                                            value,
                                        )
                                    }
                                />
                                <PayrollEditField
                                    id="edit_pph21_company_borne"
                                    label="PPh21 Ditanggung Perusahaan"
                                    value={
                                        editItemForm.data.pph21_company_borne
                                    }
                                    error={
                                        editItemForm.errors.pph21_company_borne
                                    }
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'pph21_company_borne',
                                            value,
                                        )
                                    }
                                />
                                <PayrollEditField
                                    id="edit_kasbon_deduction"
                                    disabled={
                                        run?.batch_purpose === 'additional'
                                    }
                                    label="Kasbon"
                                    value={editItemForm.data.kasbon_deduction}
                                    error={editItemForm.errors.kasbon_deduction}
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'kasbon_deduction',
                                            value,
                                        )
                                    }
                                />
                                <PayrollEditField
                                    id="edit_denda_deduction"
                                    disabled={
                                        run?.batch_purpose === 'additional'
                                    }
                                    label="Denda"
                                    value={editItemForm.data.denda_deduction}
                                    error={editItemForm.errors.denda_deduction}
                                    onChange={(value) =>
                                        editItemForm.setData(
                                            'denda_deduction',
                                            value,
                                        )
                                    }
                                />
                            </div>

                            {(editingItem.calculation_basis?.pph21_calculation?.missing_periods?.length ?? 0) > 0 && (
                                <p role="alert" className="text-sm text-destructive">
                                    Riwayat payroll belum lengkap untuk masa: {editingItem.calculation_basis?.pph21_calculation?.missing_periods.join(', ')}.
                                    Rekonsiliasi dihitung dari payroll yang sudah dirilis. Lengkapi riwayat atau koreksi nominal pajak berdasarkan bukti potong sebelum menyetujui hasilnya.
                                </p>
                            )}
                            {Object.keys(editItemForm.errors).length > 0 && (
                                <div
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {Object.values(editItemForm.errors).map(
                                        (error, index) => (
                                            <p key={index}>{error}</p>
                                        ),
                                    )}
                                </div>
                            )}
                            <CompensationRowsEditor
                                title="Tunjangan Tidak Tetap"
                                addLabel="Tambah Tunjangan Tidak Tetap"
                                rows={editItemForm.data.variable_allowances}
                                onChange={(rows) =>
                                    editItemForm.setData(
                                        'variable_allowances',
                                        rows,
                                    )
                                }
                            />

                            <CompensationRowsEditor
                                title="Bonus"
                                addLabel="Tambah Bonus"
                                rows={editItemForm.data.bonuses}
                                onChange={(rows) =>
                                    editItemForm.setData('bonuses', rows)
                                }
                            />

                            <CompensationRowsEditor
                                title="Potongan Manual / Lainnya"
                                addLabel="Tambah Potongan Manual"
                                rows={editItemForm.data.manual_deductions}
                                onChange={(rows) =>
                                    editItemForm.setData(
                                        'manual_deductions',
                                        rows,
                                    )
                                }
                            />

                            <div className="flex flex-wrap justify-end gap-2 border-t pt-4">
                                {run && !run.is_locked && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        disabled={editItemForm.processing}
                                        onClick={() =>
                                            router.put(
                                                `/hris/payrolls/${run.id}/items/${editingItem.id}`,
                                                { reset_overrides: true },
                                                {
                                                    preserveScroll: true,
                                                    onSuccess: closeEditItem,
                                                },
                                            )
                                        }
                                    >
                                        Kembalikan Nilai Otomatis
                                    </Button>
                                )}
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={closeEditItem}
                                >
                                    Batal
                                </Button>
                                <Button
                                    type="button"
                                    onClick={submitEditItem}
                                    disabled={editItemForm.processing}
                                >
                                    {editItemForm.processing
                                        ? 'Menyimpan...'
                                        : 'Simpan Perubahan'}
                                </Button>
                            </div>
                        </div>
                    ) : null}
                </DialogContent>
            </Dialog>

            <Dialog
                open={releaseDialogOpen}
                onOpenChange={(open) => {
                    setReleaseDialogOpen(open);
                    if (!open) {
                        setReleaseTaxConfirmed(false);
                        setReleaseError('');
                    }
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-emerald-700 dark:text-emerald-400">
                            <Send className="size-5" />
                            Release{' '}
                            {run?.code ?? (type === 'thr' ? 'THR' : 'Payroll')}
                        </DialogTitle>
                        <DialogDescription className="space-y-2 pt-2 text-sm">
                            <span>
                                Rilis batch <strong>{run?.code}</strong> untuk{' '}
                                <strong>
                                    {run?.unfiltered_employees_count ??
                                        run?.employees_count}{' '}
                                    karyawan
                                </strong>{' '}
                                pada periode <strong>{run?.period}</strong>?
                            </span>
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                            <p className="mb-1 font-semibold">
                                Perhatian Akses Karyawan:
                            </p>
                            <p>
                                Setelah dirilis, status payroll akan berubah
                                menjadi <strong>Release</strong> dan payslip
                                pada batch ini{' '}
                                <strong>
                                    dapat langsung diakses dan diunduh oleh
                                    karyawan dalam batch ini
                                </strong>{' '}
                                melalui portal mandiri dan aplikasi mobile.
                            </p>
                        </div>

                        {(() => {
                            const overpaymentItems = items.filter(
                                (item) =>
                                    Number(
                                        item.calculation_basis
                                            ?.tax_overpayment ?? 0,
                                    ) > 0,
                            );
                            if (overpaymentItems.length === 0) return null;
                            const totalOverpayment = overpaymentItems.reduce(
                                (sum, item) =>
                                    sum +
                                    Number(
                                        item.calculation_basis
                                            ?.tax_overpayment ?? 0,
                                    ),
                                0,
                            );
                            return (
                                <div className="rounded-lg border border-sky-200 bg-sky-50 p-3 text-xs text-sky-900 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-100">
                                    <p className="mb-1 font-semibold">
                                        Kelebihan Bayar PPh 21 (Gross-Up / Net):
                                        Rp{' '}
                                        {totalOverpayment.toLocaleString(
                                            'id-ID',
                                        )}
                                    </p>
                                    <p>
                                        Terdapat {overpaymentItems.length}{' '}
                                        karyawan dengan kelebihan bayar pajak
                                        yang <strong>tidak dicairkan</strong>{' '}
                                        otomatis ke gaji. Catat sebagai
                                        kompensasi SPT Masa PPh 21 berikutnya.
                                    </p>
                                </div>
                            );
                        })()}

                        <label className="flex cursor-pointer items-start gap-3 rounded-md border p-3 text-xs">
                            <Checkbox
                                checked={releaseTaxConfirmed}
                                onCheckedChange={(checked) =>
                                    setReleaseTaxConfirmed(checked === true)
                                }
                            />
                            <span>
                                Saya sudah meninjau dan mengonfirmasi
                                kelengkapan riwayat penghasilan serta nominal
                                PPh 21 pada batch payroll ini.
                            </span>
                        </label>

                        {releaseError && (
                            <p role="alert" className="whitespace-pre-line text-sm text-destructive">{releaseError}</p>
                        )}
                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setReleaseDialogOpen(false)}
                                disabled={isReleaseSubmitting}
                            >
                                Batal
                            </Button>
                            <Button
                                type="button"
                                className="bg-emerald-600 text-white hover:bg-emerald-700"
                                onClick={handleRelease}
                                disabled={
                                    isReleaseSubmitting || !releaseTaxConfirmed
                                }
                            >
                                {isReleaseSubmitting
                                    ? 'Merilis...'
                                    : 'Ya, Release Sekarang'}
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>

            <Dialog open={unlockDialogOpen} onOpenChange={setUnlockDialogOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Unlock className="size-5 text-primary" />
                            Unlock Payroll
                        </DialogTitle>
                        <DialogDescription>
                            {run?.locked_by_name ? (
                                <>
                                    Payroll ini di-lock oleh{' '}
                                    <b>{run.locked_by_name}</b>. Masukkan PIN
                                    berupa nomor telepon terdaftar user tersebut
                                    untuk membuka kunci (unlock).
                                </>
                            ) : (
                                'Masukkan PIN berupa nomor telepon user yang melakukan lock payroll untuk membuka kunci.'
                            )}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleUnlock} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="unlock_pin">
                                PIN (Nomor Telepon Pengunci)
                            </Label>
                            <Input
                                id="unlock_pin"
                                type="password"
                                inputMode="numeric"
                                placeholder="Contoh: 081234567890"
                                value={unlockPin}
                                onChange={(e) => setUnlockPin(e.target.value)}
                                autoFocus
                                required
                            />
                            <p className="text-xs text-muted-foreground">
                                Masukkan nomor telepon user yang melakukan lock.
                            </p>
                        </div>

                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setUnlockDialogOpen(false);
                                    setUnlockPin('');
                                }}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={isLockSubmitting || !unlockPin}
                            >
                                {isLockSubmitting
                                    ? 'Memproses...'
                                    : 'Buka Kunci (Unlock)'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={!!selectedDendaItem}
                onOpenChange={(open) => !open && setDendaModalItem(null)}
            >
                <DialogContent className="max-h-[90vh] w-full overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Info className="size-5 text-blue-500" />
                            Rincian Denda & Potongan Presensi
                        </DialogTitle>
                        <DialogDescription>
                            Detail potongan denda untuk{' '}
                            <span className="font-semibold text-foreground">
                                {selectedDendaItem?.employee_label}
                            </span>{' '}
                            (Periode {run?.period})
                        </DialogDescription>
                    </DialogHeader>

                    {selectedDendaItem
                        ? (() => {
                              const breakdown =
                                  selectedDendaItem.denda_breakdown ?? [];
                              const hasLegacyWithoutBreakdown =
                                  breakdown.length === 0 &&
                                  Number(
                                      selectedDendaItem.denda_deduction ?? 0,
                                  ) > 0;
                              const isPayrollLocked =
                                  !!run?.is_locked && !run?.is_locked_by_me;
                              const isEditable =
                                  !isPayrollLocked && !isPayrollReleased;

                              const activeTotal = Number(
                                  selectedDendaItem.denda_deduction ?? 0,
                              );
                              const lateActive =
                                  getLateDeduction(selectedDendaItem);
                              const attActive =
                                  getAttendanceDeduction(selectedDendaItem);
                              const revertedTotal = breakdown
                                  .filter((b) => b.is_reverted)
                                  .reduce(
                                      (sum, b) => sum + Number(b.amount || 0),
                                      0,
                                  );
                              const hasAnyActiveDenda =
                                  hasLegacyWithoutBreakdown ||
                                  breakdown.some((b) => !b.is_reverted);

                              return (
                                  <div className="min-w-0 space-y-4">
                                      <div className="grid min-w-0 grid-cols-2 gap-2.5 rounded-lg border bg-muted/40 p-3 sm:grid-cols-4">
                                          <div className="min-w-0">
                                              <p className="truncate text-[11px] text-muted-foreground">
                                                  Denda Keterlambatan
                                              </p>
                                              <p className="truncate text-base font-bold text-destructive">
                                                  {formatCurrency(lateActive)}
                                              </p>
                                          </div>
                                          <div className="min-w-0">
                                              <p className="truncate text-[11px] text-muted-foreground">
                                                  Potongan Kehadiran
                                              </p>
                                              <p className="truncate text-base font-bold text-destructive">
                                                  {formatCurrency(attActive)}
                                              </p>
                                          </div>
                                          <div className="min-w-0">
                                              <p className="truncate text-[11px] text-muted-foreground">
                                                  Total Denda Aktif
                                              </p>
                                              <p className="truncate text-base font-bold text-foreground">
                                                  {formatCurrency(activeTotal)}
                                              </p>
                                          </div>
                                          <div className="min-w-0">
                                              <p className="truncate text-[11px] text-muted-foreground">
                                                  Total Dibatalkan
                                              </p>
                                              <p className="truncate text-base font-semibold text-muted-foreground line-through">
                                                  {formatCurrency(
                                                      revertedTotal,
                                                  )}
                                              </p>
                                          </div>
                                      </div>

                                      <div className="max-h-[360px] min-w-0 space-y-2.5 overflow-x-hidden overflow-y-auto pr-1">
                                          {breakdown.length === 0 &&
                                          !hasLegacyWithoutBreakdown ? (
                                              <div className="py-8 text-center text-sm text-muted-foreground">
                                                  Tidak ada catatan
                                                  denda/potongan untuk karyawan
                                                  ini pada periode ini.
                                              </div>
                                          ) : null}

                                          {hasLegacyWithoutBreakdown ? (
                                              <div className="flex min-w-0 flex-col justify-between gap-3 rounded-lg border bg-card p-3 text-card-foreground sm:flex-row sm:items-center">
                                                  <div className="min-w-0 flex-1 space-y-0.5">
                                                      <div className="flex items-center gap-2">
                                                          <Badge
                                                              variant="outline"
                                                              className="text-xs"
                                                          >
                                                              Denda Payroll
                                                          </Badge>
                                                          <span className="text-sm font-medium">
                                                              Potongan Denda
                                                          </span>
                                                      </div>
                                                      <p className="text-xs break-words text-muted-foreground">
                                                          Denda manual/eksternal
                                                          yang tercatat pada
                                                          item payroll.
                                                      </p>
                                                  </div>
                                                  <div className="flex shrink-0 items-center justify-between gap-3 border-t border-border/50 pt-2 sm:justify-end sm:border-t-0 sm:pt-0">
                                                      <span className="text-sm font-semibold whitespace-nowrap">
                                                          {formatCurrency(
                                                              selectedDendaItem.denda_deduction,
                                                          )}
                                                      </span>
                                                      {isEditable && (
                                                          <Button
                                                              type="button"
                                                              size="sm"
                                                              variant="destructive"
                                                              disabled={
                                                                  revertingDendaId !==
                                                                  null
                                                              }
                                                              onClick={() =>
                                                                  handleToggleRevertDenda(
                                                                      selectedDendaItem,
                                                                      'legacy_denda',
                                                                      false,
                                                                  )
                                                              }
                                                              className="h-8 gap-1.5 whitespace-nowrap"
                                                          >
                                                              <RotateCcw className="size-3.5" />
                                                              {revertingDendaId ===
                                                              'legacy_denda'
                                                                  ? 'Memproses...'
                                                                  : 'Batalkan Denda'}
                                                          </Button>
                                                      )}
                                                  </div>
                                              </div>
                                          ) : null}

                                          {breakdown.map((entry) => {
                                              const isRevertingThis =
                                                  revertingDendaId === entry.id;
                                              const isReverted =
                                                  !!entry.is_reverted;

                                              return (
                                                  <div
                                                      key={entry.id}
                                                      className={`flex min-w-0 flex-col justify-between gap-3 rounded-lg border p-3 transition-colors sm:flex-row sm:items-center ${
                                                          isReverted
                                                              ? 'border-dashed bg-muted/30 opacity-75'
                                                              : 'border-border bg-card hover:border-border/80'
                                                      }`}
                                                  >
                                                      <div className="min-w-0 flex-1 space-y-1 pr-0 sm:pr-2">
                                                          <div className="flex flex-wrap items-center gap-2">
                                                              <Badge
                                                                  variant={
                                                                      entry.type ===
                                                                      'late_attendance'
                                                                          ? isHalfDayEntry(
                                                                                entry,
                                                                            )
                                                                              ? 'destructive'
                                                                              : 'secondary'
                                                                          : entry.type ===
                                                                              'unrecorded_cutoff'
                                                                            ? 'destructive'
                                                                            : 'outline'
                                                                  }
                                                                  className="text-xs"
                                                              >
                                                                  {entry.type_label ||
                                                                      (entry.type ===
                                                                      'late_attendance'
                                                                          ? 'Presensi Terlambat'
                                                                          : entry.type ===
                                                                              'unrecorded_cutoff'
                                                                            ? 'Potongan Alpha'
                                                                            : 'Denda Manual')}
                                                              </Badge>
                                                              {entry.date ? (
                                                                  <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                                                      <CalendarDays className="size-3" />
                                                                      {
                                                                          entry.date
                                                                      }
                                                                  </span>
                                                              ) : null}
                                                              {isReverted ? (
                                                                  <Badge
                                                                      variant="secondary"
                                                                      className="bg-amber-100 text-[10px] text-amber-800 dark:bg-amber-950 dark:text-amber-300"
                                                                  >
                                                                      Dibatalkan
                                                                      (Tidak
                                                                      Di-apply)
                                                                  </Badge>
                                                              ) : null}
                                                          </div>
                                                          <p className="text-sm font-medium break-words">
                                                              {entry.title ||
                                                                  'Denda'}
                                                              {entry.description
                                                                  ? ` — ${entry.description}`
                                                                  : ''}
                                                          </p>
                                                          {isReverted &&
                                                          entry.reverted_by ? (
                                                              <p className="text-[11px] break-words text-muted-foreground italic">
                                                                  Dibatalkan
                                                                  oleh{' '}
                                                                  {
                                                                      entry.reverted_by
                                                                  }
                                                              </p>
                                                          ) : null}
                                                      </div>

                                                      <div className="flex shrink-0 items-center justify-between gap-3 border-t border-border/50 pt-2 sm:justify-end sm:border-t-0 sm:pt-0">
                                                          <span
                                                              className={`text-sm font-semibold whitespace-nowrap ${
                                                                  isReverted
                                                                      ? 'text-muted-foreground line-through'
                                                                      : 'text-foreground'
                                                              }`}
                                                          >
                                                              {formatCurrency(
                                                                  entry.amount,
                                                              )}
                                                          </span>

                                                          {isEditable && (
                                                              <Button
                                                                  type="button"
                                                                  size="sm"
                                                                  variant={
                                                                      isReverted
                                                                          ? 'outline'
                                                                          : 'destructive'
                                                                  }
                                                                  disabled={
                                                                      revertingDendaId !==
                                                                      null
                                                                  }
                                                                  onClick={() =>
                                                                      handleToggleRevertDenda(
                                                                          selectedDendaItem,
                                                                          entry.id,
                                                                          isReverted,
                                                                      )
                                                                  }
                                                                  className="h-8 gap-1.5 whitespace-nowrap"
                                                              >
                                                                  <RotateCcw className="size-3.5" />
                                                                  {isRevertingThis
                                                                      ? 'Memproses...'
                                                                      : isReverted
                                                                        ? 'Terapkan Lagi'
                                                                        : 'Batalkan Denda'}
                                                              </Button>
                                                          )}
                                                      </div>
                                                  </div>
                                              );
                                          })}
                                      </div>

                                      <div className="flex min-w-0 flex-col-reverse items-start justify-between gap-3 border-t pt-3 sm:flex-row sm:items-center">
                                          <p className="min-w-0 flex-1 text-xs break-words text-muted-foreground">
                                              {isEditable
                                                  ? '* Membatalkan denda akan otomatis mengurangi total potongan dan memperbarui gaji bersih karyawan.'
                                                  : '* Payroll sudah disimpan/dikunci. Pembatalan denda hanya bisa dilakukan saat payroll berstatus draft & terbuka.'}
                                          </p>
                                          <div className="flex w-full shrink-0 flex-col-reverse gap-2 sm:w-auto sm:flex-row">
                                              {isEditable &&
                                              hasAnyActiveDenda ? (
                                                  <Button
                                                      type="button"
                                                      variant="destructive"
                                                      disabled={
                                                          revertingDendaId !==
                                                          null
                                                      }
                                                      onClick={() =>
                                                          handleRevertAllDenda(
                                                              selectedDendaItem,
                                                          )
                                                      }
                                                      className="w-full shrink-0 gap-1.5 sm:w-auto"
                                                  >
                                                      <RotateCcw className="size-3.5" />
                                                      {revertingDendaId ===
                                                      'all'
                                                          ? 'Membatalkan...'
                                                          : 'Batalkan Semua Denda'}
                                                  </Button>
                                              ) : null}
                                              <Button
                                                  type="button"
                                                  variant="outline"
                                                  onClick={() =>
                                                      setDendaModalItem(null)
                                                  }
                                                  className="w-full shrink-0 sm:w-auto"
                                              >
                                                  Tutup
                                              </Button>
                                          </div>
                                      </div>
                                  </div>
                              );
                          })()
                        : null}
                </DialogContent>
            </Dialog>

            <Dialog
                open={deleteBatchDialogOpen}
                onOpenChange={setDeleteBatchDialogOpen}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-destructive">
                            <Trash2 className="size-5" />
                            Hapus Batch Payroll
                        </DialogTitle>
                        <DialogDescription>
                            Tindakan ini tidak dapat dibatalkan. Seluruh data
                            kalkulasi gaji karyawan dalam batch ini akan dihapus
                            secara permanen.
                        </DialogDescription>
                    </DialogHeader>

                    {run && (
                        <div className="space-y-1.5 rounded-lg border bg-muted/40 p-3 text-sm">
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Kode Batch:
                                </span>
                                <span className="font-semibold text-foreground">
                                    {run.code}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Tipe / Tujuan:
                                </span>
                                <span className="text-foreground">
                                    {run.batch_purpose === 'additional'
                                        ? 'Pembayaran Tambahan'
                                        : 'Payroll Reguler'}{' '}
                                    ({type === 'thr' ? 'THR' : 'Bulanan'})
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Periode:
                                </span>
                                <span className="text-foreground">
                                    {run.period}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Jumlah Karyawan:
                                </span>
                                <span className="text-foreground">
                                    {run.unfiltered_employees_count ??
                                        run.employees_count}{' '}
                                    karyawan
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Total Gaji Bersih:
                                </span>
                                <span className="font-medium text-foreground">
                                    {formatCurrency(
                                        run.unfiltered_total_net_salary ??
                                            run.total_net_salary,
                                    )}
                                </span>
                            </div>
                        </div>
                    )}

                    <div className="flex justify-end gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isDeletingBatch}
                            onClick={() => setDeleteBatchDialogOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={isDeletingBatch || !run}
                            onClick={handleDeleteBatch}
                        >
                            {isDeletingBatch
                                ? 'Menghapus...'
                                : 'Ya, Hapus Batch'}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            <Dialog
                open={deletingItem !== null}
                onOpenChange={(open) => !open && setDeletingItem(null)}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-destructive">
                            <Trash2 className="size-5" />
                            Keluarkan Staff dari Payroll
                        </DialogTitle>
                        <DialogDescription>
                            Data kalkulasi gaji staff ini akan dikeluarkan dari
                            batch payroll periode {run?.period}. Total batch
                            akan dihitung ulang secara otomatis.
                        </DialogDescription>
                    </DialogHeader>

                    {deletingItem && (
                        <div className="space-y-1.5 rounded-lg border bg-muted/40 p-3 text-sm">
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Karyawan:
                                </span>
                                <span className="font-semibold text-foreground">
                                    {deletingItem.employee_label}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Divisi:
                                </span>
                                <span className="text-foreground">
                                    {deletingItem.division_name}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Gaji Bersih:
                                </span>
                                <span className="font-medium text-foreground">
                                    {formatCurrency(deletingItem.net_salary)}
                                </span>
                            </div>
                        </div>
                    )}

                    <div className="flex justify-end gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isDeletingItem}
                            onClick={() => setDeletingItem(null)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={isDeletingItem || !deletingItem}
                            onClick={handleDeleteItem}
                        >
                            {isDeletingItem
                                ? 'Mengeluarkan...'
                                : 'Ya, Keluarkan Staff'}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            <Dialog
                open={bulkDeleteStaffOpen}
                onOpenChange={setBulkDeleteStaffOpen}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-destructive">
                            <Trash2 className="size-5" />
                            Keluarkan {selectedItemIds.length} Staff dari
                            Payroll
                        </DialogTitle>
                        <DialogDescription>
                            Sebanyak {selectedItemIds.length} staff yang dipilih
                            akan dikeluarkan dari batch payroll periode{' '}
                            {run?.period}. Data kalkulasi gaji mereka akan
                            dihapus dari batch ini dan total payroll akan
                            dihitung ulang secara otomatis.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isBulkDeletingStaff}
                            onClick={() => setBulkDeleteStaffOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={
                                isBulkDeletingStaff ||
                                selectedItemIds.length === 0
                            }
                            onClick={handleBulkDeleteStaff}
                        >
                            {isBulkDeletingStaff
                                ? 'Mengeluarkan...'
                                : `Ya, Keluarkan (${selectedItemIds.length}) Staff`}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Dialog Tambah Karyawan Resign (Manual) */}
            <Dialog
                open={addResignedDialogOpen}
                onOpenChange={(open) => {
                    if (!open) {
                        setAddResignedDialogOpen(false);
                        addResignedForm.reset();
                    }
                }}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <UserPlus className="size-5 text-primary" />
                            Tambah Karyawan Resign (Input Nilai Manual)
                        </DialogTitle>
                        <DialogDescription>
                            Tambahkan karyawan yang telah resign ke batch
                            payroll periode {run?.period} dengan menginputkan
                            komponen gaji secara manual (misalnya uang pesangon,
                            kompensasi sisa cuti, atau hak gaji lainnya).
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleAddResignedSubmit}
                        className="space-y-4 pt-2"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="resigned_employee_id">
                                Pilih Karyawan Resign
                            </Label>
                            <Select
                                value={addResignedForm.data.employee_id}
                                onValueChange={(value) => {
                                    addResignedForm.setData(
                                        'employee_id',
                                        value,
                                    );
                                    const emp = (
                                        resignedEmployeeOptions ?? []
                                    ).find((e) => String(e.id) === value);
                                    if (emp && emp.base_salary > 0) {
                                        addResignedForm.setData(
                                            'base_salary',
                                            String(emp.base_salary),
                                        );
                                    }
                                }}
                            >
                                <SelectTrigger id="resigned_employee_id">
                                    <SelectValue placeholder="Pilih staf yang telah resign..." />
                                </SelectTrigger>
                                <SelectContent>
                                    {(resignedEmployeeOptions ?? [])
                                        .filter(
                                            (emp) =>
                                                !items.some(
                                                    (item) =>
                                                        item.employee_id ===
                                                        emp.id,
                                                ),
                                        )
                                        .map((emp) => (
                                            <SelectItem
                                                key={emp.id}
                                                value={String(emp.id)}
                                            >
                                                {emp.label} ·{' '}
                                                {emp.sub_company_label}
                                            </SelectItem>
                                        ))}
                                </SelectContent>
                            </Select>
                            {addResignedForm.errors.employee_id && (
                                <p className="text-xs text-destructive">
                                    {addResignedForm.errors.employee_id}
                                </p>
                            )}
                        </div>

                        {addResignedForm.data.employee_id && (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="manual_base_salary">
                                        Gaji Pokok / Pesangon / Uang Pisah (Rp)
                                    </Label>
                                    <Input
                                        id="manual_base_salary"
                                        inputMode="numeric"
                                        value={formatThousandDigits(
                                            addResignedForm.data.base_salary,
                                        )}
                                        onChange={(e) =>
                                            addResignedForm.setData(
                                                'base_salary',
                                                normalizeDigitInput(
                                                    e.target.value,
                                                ),
                                            )
                                        }
                                        placeholder="Contoh: 5.000.000"
                                    />
                                    {addResignedForm.errors.base_salary && (
                                        <p className="text-xs text-destructive">
                                            {addResignedForm.errors.base_salary}
                                        </p>
                                    )}
                                </div>

                                <CompensationRowsEditor
                                    title="Tunjangan Tetap"
                                    addLabel="Tambah Tunjangan Tetap"
                                    rows={addResignedForm.data.fixed_allowances}
                                    onChange={(rows) =>
                                        addResignedForm.setData(
                                            'fixed_allowances',
                                            rows,
                                        )
                                    }
                                />

                                <CompensationRowsEditor
                                    title="Tunjangan Lainnya / Variabel"
                                    addLabel="Tambah Tunjangan Lainnya"
                                    rows={
                                        addResignedForm.data.variable_allowances
                                    }
                                    onChange={(rows) =>
                                        addResignedForm.setData(
                                            'variable_allowances',
                                            rows,
                                        )
                                    }
                                />

                                <CompensationRowsEditor
                                    title="Bonus / Kompensasi / Pesangon Tambahan"
                                    addLabel="Tambah Bonus / Kompensasi"
                                    rows={addResignedForm.data.bonuses}
                                    onChange={(rows) =>
                                        addResignedForm.setData('bonuses', rows)
                                    }
                                />

                                <CompensationRowsEditor
                                    title="Potongan Manual"
                                    addLabel="Tambah Potongan Manual"
                                    rows={
                                        addResignedForm.data.manual_deductions
                                    }
                                    onChange={(rows) =>
                                        addResignedForm.setData(
                                            'manual_deductions',
                                            rows,
                                        )
                                    }
                                />

                                <div className="rounded-lg border bg-muted/40 p-4">
                                    <div className="flex items-center justify-between text-sm">
                                        <span className="font-medium text-foreground">
                                            Total Gaji Bersih (Take Home Pay)
                                        </span>
                                        <span className="text-lg font-bold text-emerald-600 dark:text-emerald-400">
                                            {formatCurrency(manualNetSalary)}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Dihitung dari Gaji Pokok + Total
                                        Tunjangan + Total Bonus - Total
                                        Potongan.
                                    </p>
                                </div>
                            </>
                        )}

                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setAddResignedDialogOpen(false);
                                    addResignedForm.reset();
                                }}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    !addResignedForm.data.employee_id ||
                                    addResignedForm.processing
                                }
                            >
                                {addResignedForm.processing
                                    ? 'Menyimpan...'
                                    : 'Tambahkan ke Batch'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog
                open={taxOverpaymentDialogOpen}
                onOpenChange={setTaxOverpaymentDialogOpen}
            >
                <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Kelebihan Bayar PPh 21 (Gross-Up / Net)
                        </DialogTitle>
                        <DialogDescription>
                            Nominal kelebihan bayar pajak di bawah ini{' '}
                            <strong>tidak dicairkan otomatis</strong> ke gaji
                            karyawan karena PPh 21 ditanggung perusahaan. Sesuai
                            PMK 168/2023, kelebihan bayar ini dapat
                            dikompensasikan perusahaan ke SPT Masa PPh 21
                            berikutnya.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="divide-y rounded-lg border text-sm">
                        {items
                            .filter(
                                (item) =>
                                    Number(
                                        item.calculation_basis
                                            ?.tax_overpayment ?? 0,
                                    ) > 0,
                            )
                            .map((item) => {
                                const methodLabel =
                                    item.calculation_basis
                                        ?.tax_overpayment_method ===
                                        'ter_bulanan_net' ||
                                    item.pph21_method === 'ter_bulanan_net'
                                        ? 'Net'
                                        : 'Gross-Up';
                                return (
                                    <div
                                        key={`overpay-${item.id}`}
                                        className="flex items-center justify-between gap-3 px-3 py-2.5"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {item.employee_label}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Metode: {methodLabel}
                                            </p>
                                        </div>
                                        <span className="shrink-0 font-semibold text-sky-700 dark:text-sky-300">
                                            Rp{' '}
                                            {Number(
                                                item.calculation_basis
                                                    ?.tax_overpayment ?? 0,
                                            ).toLocaleString('id-ID')}
                                        </span>
                                    </div>
                                );
                            })}
                    </div>
                    <div className="flex justify-end">
                        <Button
                            type="button"
                            onClick={() => setTaxOverpaymentDialogOpen(false)}
                        >
                            Tutup
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
            <Dialog open={bulkCompOpen} onOpenChange={setBulkCompOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Bulk Tunjangan / Potongan</DialogTitle>
                        <DialogDescription>
                            Tambahkan komponen untuk perhitungan payroll karyawan terpilih. Komponen berlaku pada generate berikutnya; payroll yang sudah dibuat perlu digenerate ulang.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            bulkCompForm.post('/hris/payrolls/bulk-compensation', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    bulkCompForm.reset();
                                    setBulkCompOpen(false);
                                },
                            });
                        }}
                        className="space-y-4 text-sm"
                    >
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1.5">
                                <Label>Jenis</Label>
                                <div className="relative">
                                    <select
                                        className="block h-9 w-full appearance-none rounded-md border bg-background pl-3 pr-9 text-sm"
                                        value={bulkCompForm.data.component_type}
                                        onChange={(e) =>
                                            bulkCompForm.setData(
                                                'component_type',
                                                e.target.value as 'allowance' | 'deduction',
                                            )
                                        }
                                    >
                                        <option value="allowance">Tunjangan</option>
                                        <option value="deduction">Potongan</option>
                                    </select>
                                    <ChevronDown className="pointer-events-none absolute top-2.5 right-3 size-4 text-muted-foreground" />
                                </div>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Tipe Perhitungan</Label>
                                <div className="relative">
                                    <select
                                        className="block h-9 w-full appearance-none rounded-md border bg-background pl-3 pr-9 text-sm"
                                        value={bulkCompForm.data.calculation_type}
                                        onChange={(e) =>
                                            bulkCompForm.setData(
                                                'calculation_type',
                                                e.target.value as 'monthly' | 'daily',
                                            )
                                        }
                                    >
                                        <option value="monthly">Bulanan</option>
                                        <option value="daily">Harian</option>
                                    </select>
                                    <ChevronDown className="pointer-events-none absolute top-2.5 right-3 size-4 text-muted-foreground" />
                                </div>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1.5">
                                <Label>Nama Komponen</Label>
                                <Input
                                    value={bulkCompForm.data.name}
                                    onChange={(e) =>
                                        bulkCompForm.setData('name', e.target.value)
                                    }
                                    placeholder="Contoh: Tunjangan Makan"
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Nominal (Rp)</Label>
                                <Input
                                    type="text"
                                    inputMode="numeric"
                                    placeholder="0"
                                    value={
                                        bulkCompForm.data.amount === ''
                                            ? ''
                                            : Number(
                                                  bulkCompForm.data.amount,
                                              ).toLocaleString('id-ID')
                                    }
                                    onChange={(e) => {
                                        const raw = e.target.value.replace(
                                            /\D/g,
                                            '',
                                        );
                                        bulkCompForm.setData('amount', raw);
                                    }}
                                    required
                                />
                            </div>
                        </div>

                        <div className="space-y-2">
                            <div className="flex items-center justify-between">
                                <Label>
                                    Pilih Karyawan ({bulkCompForm.data.employee_ids.length} dipilih)
                                </Label>
                                <button
                                    type="button"
                                    className="text-xs font-medium text-primary hover:underline"
                                    onClick={() => {
                                        const allIds = bulkCompEmployees.map((emp) => emp.id);
                                        const allSelected =
                                            allIds.length > 0 &&
                                            allIds.every((id) =>
                                                bulkCompForm.data.employee_ids.includes(id),
                                            );
                                        bulkCompForm.setData(
                                            'employee_ids',
                                            allSelected ? [] : allIds,
                                        );
                                    }}
                                >
                                    {bulkCompEmployees.length > 0 &&
                                    bulkCompEmployees.every((emp) =>
                                        bulkCompForm.data.employee_ids.includes(emp.id),
                                    )
                                        ? 'Batal Pilih Semua'
                                        : 'Pilih Semua'}
                                </button>
                            </div>
                            <div className="max-h-48 space-y-1 overflow-y-auto rounded-md border p-2">
                                {bulkCompEmployees.map((emp) => {
                                    const checked =
                                        bulkCompForm.data.employee_ids.includes(emp.id);
                                    return (
                                        <label
                                            key={emp.id}
                                            className="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 hover:bg-muted/50"
                                        >
                                            <input
                                                type="checkbox"
                                                className="size-4 rounded border-gray-300"
                                                checked={checked}
                                                onChange={(e) => {
                                                    const next = e.target.checked
                                                        ? [
                                                              ...bulkCompForm.data
                                                                  .employee_ids,
                                                              emp.id,
                                                          ]
                                                        : bulkCompForm.data.employee_ids.filter(
                                                              (id) => id !== emp.id,
                                                          );
                                                    bulkCompForm.setData(
                                                        'employee_ids',
                                                        next,
                                                    );
                                                }}
                                            />
                                            <span className="truncate font-medium">
                                                {emp.full_name}
                                            </span>
                                            <span className="ml-auto text-xs text-muted-foreground">
                                                {emp.employee_code}
                                            </span>
                                        </label>
                                    );
                                })}
                            </div>
                        </div>

                        {Object.keys(bulkCompForm.errors).length > 0 && (
                            <div role="alert" className="text-sm text-destructive">
                                {Object.entries(bulkCompForm.errors).map(([field, message]) => (
                                    <p key={field}>{message}</p>
                                ))}
                            </div>
                        )}
                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setBulkCompOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    bulkCompForm.processing ||
                                    bulkCompForm.data.employee_ids.length === 0
                                }
                            >
                                {bulkCompForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan ke Karyawan Terpilih'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}

function CompensationRowsEditor({
    title,
    addLabel,
    rows,
    onChange,
    showProration = false,
    onProrationChange,
}: {
    showProration?: boolean;
    onProrationChange?: (index: number, prorate: boolean) => void;
    title: string;
    addLabel: string;
    rows: CompensationRow[];
    onChange: (rows: CompensationRow[]) => void;
}) {
    return (
        <div className="space-y-2 border-t pt-4">
            <Label>{title}</Label>
            {rows.map((row, index) => (
                <div
                    key={index}
                    className="grid gap-2 sm:grid-cols-[1fr_180px_36px]"
                >
                    <Input
                        aria-label={`${title} ${index + 1}`}
                        value={row.name}
                        placeholder="Nama komponen"
                        onChange={(event) => {
                            const next = [...rows];
                            next[index] = {
                                ...next[index],
                                name: event.target.value,
                            };
                            onChange(next);
                        }}
                    />
                    <Input
                        aria-label={`Nominal ${title} ${index + 1}`}
                        inputMode="numeric"
                        value={formatThousandDigits(row.amount)}
                        placeholder="500.000"
                        onChange={(event) => {
                            const next = [...rows];
                            next[index] = {
                                ...next[index],
                                amount: normalizeDigitInput(event.target.value),
                            };
                            onChange(next);
                        }}
                    />
                    {showProration && (
                        <label className="flex items-center gap-2 text-sm sm:col-span-3 sm:row-start-2">
                            <input className="h-5 w-9 cursor-pointer appearance-none rounded-full bg-muted-foreground/40 p-0.5 transition-colors before:block before:size-4 before:rounded-full before:bg-white before:transition-transform checked:bg-primary checked:before:translate-x-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring" type="checkbox" role="switch" checked={row.prorate !== false}
                                onChange={(event) => onProrationChange?.(index, event.target.checked)} />
                            Ikuti prorata hari kerja
                        </label>
                    )}
                    <Button
                        type="button"
                        size="icon"
                        variant="ghost"
                        title={`Hapus ${title.toLowerCase()}`}
                        onClick={() =>
                            onChange(
                                rows.filter(
                                    (_, rowIndex) => rowIndex !== index,
                                ),
                            )
                        }
                    >
                        <Trash2 className="size-4" />
                    </Button>
                </div>
            ))}
            <Button
                type="button"
                size="sm"
                variant="outline"
                onClick={() => onChange([...rows, { name: '', amount: '' }])}
            >
                <Plus className="size-4" />
                {addLabel}
            </Button>
        </div>
    );
}

function PayrollEditField({
    id,
    label,
    value,
    error,
    disabled = false,
    onChange,
    currency = true,
    allowNegative = false,
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    disabled?: boolean;
    onChange: (value: string) => void;
    currency?: boolean;
    allowNegative?: boolean;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                disabled={disabled}
                id={id}
                inputMode={currency ? 'numeric' : 'decimal'}
                value={currency ? `${allowNegative && value.startsWith('-') ? '-' : ''}${formatThousandDigits(value.replace(/^-/, ''))}` : value}
                onChange={(event) =>
                    onChange(
                        currency
                            ? `${allowNegative && event.target.value.startsWith('-') ? '-' : ''}${normalizeDigitInput(event.target.value)}`
                            : event.target.value,
                    )
                }
            />
            {error ? <p className="text-xs text-destructive">{error}</p> : null}
        </div>
    );
}
