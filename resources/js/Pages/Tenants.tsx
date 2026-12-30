import { FormEvent, useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Pencil, Plus, Trash2, UserRound, Users } from 'lucide-react';
import DashboardShell from '../components/DashboardShell';

type Room = { id: number; room_number: number; type: string; monthly_rent: string };
type Tenant = { id: number; room_id: number; name: string; phone: string | null; id_number: string | null; move_in_date: string | null; deposit_amount: string | null; deposit_paid_at: string | null; deposit_method: string | null; room: Room | null };
type TenantFormData = { room_id: number | ''; name: string; id_number: string; phone: string; move_in_date: string; deposit_amount: string; deposit_paid_at: string; deposit_method: string };
const money = (amount: number | string) => `KSh ${new Intl.NumberFormat('en-KE').format(Number(amount))}`;

export default function Tenants({ tenants, rooms }: { tenants: Tenant[]; rooms: Room[] }) {
    const [editing, setEditing] = useState<Tenant | null>(null);
    const form = useForm<TenantFormData>({
        room_id: rooms[0]?.id ?? '',
        name: '',
        id_number: '',
        phone: '',
        move_in_date: '',
        deposit_amount: rooms[0]?.monthly_rent ?? '',
        deposit_paid_at: new Date().toISOString().slice(0, 10),
        deposit_method: 'mpesa',
    });
    const availableRooms = rooms.filter(room => !tenants.some(tenant => tenant.room_id === room.id && tenant.id !== editing?.id));

    function resetForm(): void {
        setEditing(null);
        form.reset();
        form.clearErrors();
    }

    function editTenant(tenant: Tenant): void {
        setEditing(tenant);
        form.setData({
            room_id: tenant.room_id,
            name: tenant.name,
            id_number: tenant.id_number ?? '',
            phone: tenant.phone ?? '',
            move_in_date: tenant.move_in_date?.slice(0, 10) ?? '',
            deposit_amount: tenant.deposit_amount ?? '',
            deposit_paid_at: tenant.deposit_paid_at?.slice(0, 10) ?? '',
            deposit_method: tenant.deposit_method ?? 'mpesa',
        });
    }

    function selectRoom(roomId: number): void {
        const room = rooms.find(item => item.id === roomId);
        form.setData({
            ...form.data,
            room_id: roomId,
            deposit_amount: editing ? form.data.deposit_amount : room?.monthly_rent ?? '',
        });
    }

    function submit(event: FormEvent): void {
        event.preventDefault();
        if (editing) {
            form.patch(`/tenants/${editing.id}`, { onSuccess: resetForm });
            return;
        }
        form.post('/tenants', { onSuccess: resetForm });
    }

    return <>
        <Head title="Tenants" />
        <DashboardShell>
            <div className="inner-page">
                <Link href="/dashboard" className="back-link"><ArrowLeft size={15} /> Back to overview</Link>
                <div className="inner-heading"><div><div className="eyebrow"><Users size={13} /> TENANT MANAGEMENT</div><h1>Tenants</h1><p>Assign residents to rooms and keep their phone and ID details up to date.</p></div></div>
                <div className="tenant-layout">
                    <section className="panel payment-form">
                        <div className="panel-heading"><div><h2>{editing ? 'Edit tenant' : 'Add a tenant'}</h2><p>{editing ? 'Update tenant details or room assignment.' : 'The one-month rent deposit must be paid before move-in.'}</p></div><span className="setting-icon"><UserRound size={17} /></span></div>
                        <form onSubmit={submit} className="tenant-form">
                            <label className="field-label">FULL NAME<input required value={form.data.name} onChange={event => form.setData('name', event.target.value)} />{form.errors.name && <small className="error">{form.errors.name}</small>}</label>
                            <label className="field-label">ROOM<select required value={form.data.room_id} onChange={event => selectRoom(Number(event.target.value))}><option value="">Select a room</option>{availableRooms.map(room => <option key={room.id} value={room.id}>Room {String(room.room_number).padStart(2, '0')} · {money(room.monthly_rent)}/month</option>)}</select>{form.errors.room_id && <small className="error">{form.errors.room_id}</small>}</label>
                            <div className="fields-row"><label className="field-label">ID NUMBER<input required maxLength={32} value={form.data.id_number} onChange={event => form.setData('id_number', event.target.value)} />{form.errors.id_number && <small className="error">{form.errors.id_number}</small>}</label><label className="field-label">PHONE<input value={form.data.phone} onChange={event => form.setData('phone', event.target.value)} />{form.errors.phone && <small className="error">{form.errors.phone}</small>}</label></div>
                            <label className="field-label">MOVE-IN DATE<input type="date" value={form.data.move_in_date} onChange={event => form.setData('move_in_date', event.target.value)} />{form.errors.move_in_date && <small className="error">{form.errors.move_in_date}</small>}</label>
                            {!editing && <div className="deposit-fields"><div className="deposit-note"><strong>Required security deposit</strong><span>One month of rent must be received on or before the move-in date.</span></div><div className="fields-row"><label className="field-label">DEPOSIT AMOUNT (KSH)<input required readOnly type="number" value={form.data.deposit_amount} />{form.errors.deposit_amount && <small className="error">{form.errors.deposit_amount}</small>}</label><label className="field-label">DEPOSIT PAID DATE<input required type="date" value={form.data.deposit_paid_at} onChange={event => form.setData('deposit_paid_at', event.target.value)} />{form.errors.deposit_paid_at && <small className="error">{form.errors.deposit_paid_at}</small>}</label></div><label className="field-label">DEPOSIT PAYMENT METHOD<select required value={form.data.deposit_method} onChange={event => form.setData('deposit_method', event.target.value)}><option value="mpesa">M-Pesa</option><option value="cash">Cash</option><option value="bank">Bank</option></select>{form.errors.deposit_method && <small className="error">{form.errors.deposit_method}</small>}</label></div>}
                            <div className="form-actions">{editing && <button type="button" className="button button-light" onClick={resetForm}>Cancel</button>}<button className="button button-primary" disabled={form.processing}><Plus size={15} /> {editing ? 'Save changes' : 'Add tenant'}</button></div>
                        </form>
                    </section>
                    <section className="panel history-panel tenant-list-panel"><div className="panel-heading"><div><h2>Current tenants</h2><p>{tenants.length} assigned across 8 rooms</p></div><span className="history-count">{8 - tenants.length} vacant</span></div>
                        {tenants.length ? <div className="table-wrap"><table><thead><tr><th>TENANT</th><th>ROOM</th><th>PHONE / ID NUMBER</th><th>DEPOSIT</th><th>MOVE-IN</th><th /></tr></thead><tbody>{tenants.map(tenant => <tr key={tenant.id}><td><strong className="tenant-name"><span className="tenant-avatar">{tenant.name.slice(0, 1)}</span>{tenant.name}</strong></td><td>Room {String(tenant.room?.room_number ?? '—').padStart(2, '0')}</td><td>{tenant.phone || tenant.id_number || '—'}</td><td>{tenant.deposit_amount ? money(tenant.deposit_amount) : 'Not recorded'}</td><td>{tenant.move_in_date ? new Date(`${tenant.move_in_date.slice(0, 10)}T00:00:00`).toLocaleDateString('en-KE') : '—'}</td><td className="tenant-actions"><button className="icon-button" aria-label={`Edit ${tenant.name}`} onClick={() => editTenant(tenant)}><Pencil size={14} /></button><Link href={`/tenants/${tenant.id}`} method="delete" as="button" className="icon-button delete-button" aria-label={`Remove ${tenant.name}`} onBefore={() => confirm(`Remove ${tenant.name} from the room?`)}><Trash2 size={14} /></Link></td></tr>)}</tbody></table></div> : <div className="empty-state"><div className="empty-art"><div className="empty-art-circle"><Users size={26} /></div><span className="empty-spark one">✳</span></div><strong>No tenants added yet</strong><p>Add the first tenant using the form.</p></div>}
                    </section>
                </div>
            </div>
        </DashboardShell>
    </>;
}
