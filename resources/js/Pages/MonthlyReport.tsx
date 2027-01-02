import { Head, Link } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { ArrowLeft, Download, FileBarChart, Receipt, Wallet } from 'lucide-react';
import DashboardShell from '../components/DashboardShell';

type Room = { id: number; number: number; type: string; tenant: string | null; expected: number; collected: number; balance: number; due_date: string; status: string };
type Summary = { expected: number; collected: number; outstanding: number; expenses: number; net: number; deposits_received: number; paid: number; partial: number; overdue: number };
const money = (amount: number) => `KSh ${new Intl.NumberFormat('en-KE').format(amount)}`;

export default function MonthlyReport({ period, summary, rooms }: { period: string; summary: Summary; rooms: Room[] }) {
    const [selectedPeriod, setSelectedPeriod] = useState(period);
    function changePeriod(event: FormEvent): void {
        event.preventDefault();
        window.location.href = `/reports/monthly?period=${selectedPeriod}`;
    }

    const month = new Date(`${period}-01T00:00:00`).toLocaleDateString('en-KE', { month: 'long', year: 'numeric' });

    return <>
        <Head title="Monthly report" />
        <DashboardShell>
            <div className="inner-page">
                <Link href="/dashboard" className="back-link"><ArrowLeft size={15} /> Back to overview</Link>
                <div className="room-title-row">
                    <div><div className="eyebrow"><FileBarChart size={13} /> RENT REPORT</div><h1>Monthly report</h1><p>Rent collection and operating expenses for {month}.</p></div>
                    <div className="room-title-actions"><Link href={`/expenses?period=${period}`} className="button button-light"><Receipt size={15} /> Manage expenses</Link><Link href={`/reports/monthly/export?period=${period}`} className="button button-primary"><Download size={15} /> Export CSV</Link></div>
                </div>
                <form onSubmit={changePeriod} className="report-filter panel"><label className="field-label">REPORTING MONTH<input type="month" name="period" value={selectedPeriod} onChange={event => setSelectedPeriod(event.target.value)} /></label><button className="button button-light button-small">View month</button></form>
                <section className="metric-grid report-metrics">
                    <article className="metric"><div className="metric-top"><span>Expected rent</span><span className="metric-icon lime"><Wallet size={17} /></span></div><strong className="metric-value">{money(summary.expected)}</strong><div className="metric-foot">Across {rooms.length} rooms</div></article>
                    <article className="metric"><div className="metric-top"><span>Collected</span><span className="metric-icon green"><Wallet size={17} /></span></div><strong className="metric-value">{money(summary.collected)}</strong><div className="metric-foot">{summary.paid} rooms paid in full</div></article>
                    <article className="metric"><div className="metric-top"><span>Outstanding</span><span className="metric-icon peach"><Wallet size={17} /></span></div><strong className="metric-value">{money(summary.outstanding)}</strong><div className="metric-foot">{summary.partial} partial · {summary.overdue} overdue</div></article>
                    <article className="metric"><div className="metric-top"><span>Expenses</span><span className="metric-icon peach"><Receipt size={17} /></span></div><strong className="metric-value">{money(summary.expenses)}</strong><div className="metric-foot">Recorded for this month</div></article>
                    <article className="metric"><div className="metric-top"><span>Net after expenses</span><span className="metric-icon lavender"><FileBarChart size={17} /></span></div><strong className="metric-value">{money(summary.net)}</strong><div className="metric-foot">Collected rent minus expenses</div></article>
                    <article className="metric"><div className="metric-top"><span>Deposits received</span><span className="metric-icon green"><Wallet size={17} /></span></div><strong className="metric-value">{money(summary.deposits_received)}</strong><div className="metric-foot">Received in this month</div></article>
                </section>
                <section className="panel history-panel"><div className="panel-heading"><div><h2>Room-by-room report</h2><p>Expected rent, payments, and current balance for each room</p></div></div><div className="table-wrap"><table><thead><tr><th>ROOM</th><th>TENANT</th><th>EXPECTED</th><th>COLLECTED</th><th>BALANCE</th><th>DUE DATE</th><th>STATUS</th></tr></thead><tbody>{rooms.map(room => <tr key={room.id}><td><Link className="report-room-link" href={`/rooms/${room.id}`}>Room {String(room.number).padStart(2, '0')}</Link></td><td>{room.tenant ?? 'Unassigned'}</td><td>{money(room.expected)}</td><td className="amount-cell">{money(room.collected)}</td><td className="amount-cell">{money(room.balance)}</td><td>{new Date(`${room.due_date}T00:00:00`).toLocaleDateString('en-KE', { day: 'numeric', month: 'short' })}</td><td><span className={`status status-${room.status}`}><i />{room.status[0].toUpperCase() + room.status.slice(1)}</span></td></tr>)}</tbody></table></div></section>
            </div>
        </DashboardShell>
    </>;
}
