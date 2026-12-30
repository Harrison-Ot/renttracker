import { FormEvent, useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Pencil, Plus, Receipt, Trash2 } from 'lucide-react';
import DashboardShell from '../components/DashboardShell';

type Expense = { id: number; category: string; description: string; amount: string; expense_date: string; payment_method: string };
type FormData = { category: string; description: string; amount: string; expense_date: string; payment_method: string };
const categories = ['maintenance', 'utilities', 'cleaning', 'repairs', 'rates', 'other'];
const money = (amount: number | string) => `KSh ${new Intl.NumberFormat('en-KE').format(Number(amount))}`;

export default function Expenses({ period, expenses, total }: { period: string; expenses: Expense[]; total: number }) {
    const [selectedPeriod, setSelectedPeriod] = useState(period);
    const [editing, setEditing] = useState<Expense | null>(null);
    const form = useForm<FormData>({ category: 'maintenance', description: '', amount: '', expense_date: `${period}-01`, payment_method: 'mpesa' });

    function resetForm(): void {
        setEditing(null);
        form.reset();
        form.clearErrors();
    }

    function editExpense(expense: Expense): void {
        setEditing(expense);
        form.setData({
            category: expense.category,
            description: expense.description,
            amount: String(Number(expense.amount)),
            expense_date: expense.expense_date.slice(0, 10),
            payment_method: expense.payment_method,
        });
    }

    function submit(event: FormEvent): void {
        event.preventDefault();
        if (editing) {
            form.patch(`/expenses/${editing.id}`, { onSuccess: resetForm });
            return;
        }
        form.post('/expenses', { onSuccess: resetForm });
    }

    function changePeriod(event: FormEvent): void {
        event.preventDefault();
        window.location.href = `/expenses?period=${selectedPeriod}`;
    }

    return <>
        <Head title="Expenses" />
        <DashboardShell>
            <div className="inner-page">
                <Link href="/dashboard" className="back-link"><ArrowLeft size={15} /> Back to overview</Link>
                <div className="room-title-row"><div><div className="eyebrow"><Receipt size={13} /> PROPERTY COSTS</div><h1>Monthly expenses</h1><p>Record property spending and see its effect on monthly net income.</p></div><div className="expense-total"><span>Total for {period}</span><strong>{money(total)}</strong></div></div>
                <form onSubmit={changePeriod} className="report-filter panel"><label className="field-label">EXPENSE MONTH<input type="month" value={selectedPeriod} onChange={event => setSelectedPeriod(event.target.value)} /></label><button className="button button-light button-small">View month</button></form>
                <div className="tenant-layout expense-layout">
                    <section className="panel payment-form"><div className="panel-heading"><div><h2>{editing ? 'Edit expense' : 'Add an expense'}</h2><p>Enter the cost and the date it was paid.</p></div><span className="setting-icon"><Receipt size={17} /></span></div>
                        <form onSubmit={submit} className="tenant-form">
                            <label className="field-label">CATEGORY<select value={form.data.category} onChange={event => form.setData('category', event.target.value)}>{categories.map(category => <option key={category} value={category}>{category[0].toUpperCase() + category.slice(1)}</option>)}</select>{form.errors.category && <small className="error">{form.errors.category}</small>}</label>
                            <label className="field-label">DESCRIPTION<input required maxLength={255} value={form.data.description} onChange={event => form.setData('description', event.target.value)} placeholder="e.g. Repair water pipe" />{form.errors.description && <small className="error">{form.errors.description}</small>}</label>
                            <div className="fields-row"><label className="field-label">AMOUNT (KSH)<input required min="0.01" step="0.01" type="number" value={form.data.amount} onChange={event => form.setData('amount', event.target.value)} />{form.errors.amount && <small className="error">{form.errors.amount}</small>}</label><label className="field-label">DATE<input required type="date" value={form.data.expense_date} onChange={event => form.setData('expense_date', event.target.value)} />{form.errors.expense_date && <small className="error">{form.errors.expense_date}</small>}</label></div>
                            <label className="field-label">PAYMENT METHOD<select value={form.data.payment_method} onChange={event => form.setData('payment_method', event.target.value)}><option value="mpesa">M-Pesa</option><option value="cash">Cash</option><option value="bank">Bank</option></select>{form.errors.payment_method && <small className="error">{form.errors.payment_method}</small>}</label>
                            <div className="form-actions">{editing && <button type="button" className="button button-light" onClick={resetForm}>Cancel</button>}<button className="button button-primary" disabled={form.processing}><Plus size={15} /> {editing ? 'Save changes' : 'Add expense'}</button></div>
                        </form>
                    </section>
                    <section className="panel history-panel tenant-list-panel"><div className="panel-heading"><div><h2>Expenses for {period}</h2><p>{expenses.length} recorded {expenses.length === 1 ? 'expense' : 'expenses'}</p></div><span className="history-count">{money(total)}</span></div>
                        {expenses.length ? <div className="table-wrap"><table><thead><tr><th>DATE</th><th>CATEGORY</th><th>DESCRIPTION</th><th>METHOD</th><th className="align-right">AMOUNT</th><th /></tr></thead><tbody>{expenses.map(expense => <tr key={expense.id}><td>{new Date(`${expense.expense_date.slice(0, 10)}T00:00:00`).toLocaleDateString('en-KE', { day: 'numeric', month: 'short', year: 'numeric' })}</td><td>{expense.category[0].toUpperCase() + expense.category.slice(1)}</td><td>{expense.description}</td><td>{expense.payment_method === 'mpesa' ? 'M-Pesa' : expense.payment_method}</td><td className="align-right amount-cell">{money(expense.amount)}</td><td className="tenant-actions"><button type="button" className="icon-button" aria-label={`Edit ${expense.description}`} onClick={() => editExpense(expense)}><Pencil size={14} /></button><Link href={`/expenses/${expense.id}`} method="delete" as="button" className="icon-button delete-button" aria-label={`Delete ${expense.description}`} onBefore={() => confirm(`Delete expense “${expense.description}”?`)}><Trash2 size={14} /></Link></td></tr>)}</tbody></table></div> : <div className="empty-state"><div className="empty-art"><div className="empty-art-circle"><Receipt size={26} /></div></div><strong>No expenses recorded</strong><p>Add spending to include it in this month’s net income.</p></div>}
                    </section>
                </div>
            </div>
        </DashboardShell>
    </>;
}
