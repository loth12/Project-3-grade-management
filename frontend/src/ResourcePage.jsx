import { useMemo, useState } from 'react'
import { useMutation, useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { Eye, Pencil, Plus, RefreshCw, Search, Trash2, Upload } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { api, apiMessage, resourceApi, unwrapCollection } from './api'
import { resources, labelFields } from './resourceConfig'
import { useAuth } from './AuthContext'
import { Alert, Button, EmptyState, PageHeading, Pagination } from './components'
import { relatedDisplay } from './relatedLabels'

function labelOf(t, key) { return t(labelFields[key] || key.replaceAll('_', ' ')) }
function valuesFromRow(row) { const result = {}; for (const [key, value] of Object.entries(row || {})) if (typeof value !== 'object' && !['id', 'created_at', 'updated_at'].includes(key)) result[key] = value ?? ''; return result }
async function relationPages(source) { const first = unwrapCollection((await api.get(`/${source}`, { params: { page: 1 } })).data, source.replaceAll('-', '_')); const pages = await Promise.all(Array.from({ length: Math.max(0, first.last_page - 1) }, (_, index) => api.get(`/${source}`, { params: { page: index + 2 } }))); return [...(first.data || []), ...pages.flatMap((page) => unwrapCollection(page.data, source.replaceAll('-', '_')).data || [])] }

function ResourceForm({ resource, initial, onSave, onCancel, busy, error }) {
  const { t } = useTranslation()
  const [form, setForm] = useState(() => ({ ...Object.fromEntries(resource.fields.filter((field) => field.type === 'boolean').map((field) => [field.name, field.defaultValue ?? (field.name !== 'is_primary_contact')])), ...Object.fromEntries(resource.fields.filter((field) => field.name === 'status' || field.name === 'enrollment_type').map((field) => [field.name, field.defaultValue ?? (field.name === 'enrollment_type' ? 'NEW' : resource.key === 'deliberations' ? 'DRAFT' : resource.key === 'grades' ? 'GRADED' : resource.key === 'gradeValidations' ? 'PENDING' : resource.key === 'enrollments' ? 'ACTIVE' : '')])), ...(initial || {}) }))
  const relationFields = resource.fields.filter((field) => field.type === 'relation')
  const relationQueries = useQueries({ queries: relationFields.map((field) => ({ queryKey: ['relation', field.source], queryFn: () => relationPages(field.source), staleTime: 300000 })) })
  const relationData = Object.fromEntries(relationFields.map((field, index) => [field.name, relationQueries[index]?.data || []]))
  function set(key, value) { setForm((current) => ({ ...current, [key]: value })) }
  function choiceLabel(field, value) {
    if (resource.key !== 'users') return value
    if (field.name === 'account_status') return t(`accountStatus${value[0]}${value.slice(1).toLowerCase()}`, { defaultValue: value })
    if (field.name === 'role') return t(`role${value[0]}${value.slice(1).toLowerCase()}`, { defaultValue: value })
    return value
  }
  function submit(event) { event.preventDefault(); const body = {}; for (const field of resource.fields) { const value = form[field.name]; if (value === undefined) continue; if (value === '' && field.type !== 'textarea') continue; const normalized = value === '' && field.type === 'textarea' ? null : field.type === 'number' || field.type === 'relation' ? Number(value) : field.type === 'boolean' ? value === true || value === 'true' : value; if (initial && Object.hasOwn(initial, field.name) && String(initial[field.name]) === String(normalized)) continue; body[field.name] = normalized } if (resource.key === 'users' && Object.hasOwn(body, 'profile_id') && form.account_status === 'APPROVED') { body.account_status = form.account_status; body.role = form.role } if (resource.endpoint === 'enrollments' && form.status === 'ACTIVE' && initial?.status && initial.status !== 'ACTIVE' && form.ended_at === '') body.ended_at = null; onSave(body) }
  return <form onSubmit={submit} className="form-stack">
    {error && <Alert>{error}</Alert>}
    <div className="form-grid">{resource.fields.map((field) => <label className={`field ${field.type === 'textarea' ? 'field-wide' : ''}`} key={field.name}><span>{labelOf(t, field.name)} <i>*</i></span>
      {field.type === 'textarea' ? <textarea rows="3" value={form[field.name] ?? ''} onChange={(e) => set(field.name, e.target.value)} required={['reason'].includes(field.name)} />
        : field.type === 'select' ? <select value={form[field.name] ?? ''} onChange={(e) => { const value = e.target.value; set(field.name, value); if (resource.endpoint === 'enrollments' && field.name === 'status' && value === 'ACTIVE') set('ended_at', null) }}><option value="">{t('choose')}</option>{field.values.map((value) => <option key={value} value={value}>{choiceLabel(field, value)}</option>)}</select>
          : field.type === 'relation' ? <select value={form[field.name] ?? ''} onChange={(e) => { const value = e.target.value; set(field.name, value); if (resource.endpoint === 'enrollments' && field.name === 'status' && value === 'ACTIVE') set('ended_at', null) }}><option value="">{t('choose')}</option>{(relationData[field.name] || []).map((item) => <option key={item.id} value={item.id}>#{item.id} · {item.name || item.title || [item.first_name, item.last_name].filter(Boolean).join(' ') || item.code || `${field.source} ${item.id}`}</option>)}</select>
            : field.type === 'boolean' ? <select value={String(form[field.name] ?? false)} onChange={(e) => set(field.name, e.target.value === 'true')}><option value="true">{t('yes')}</option><option value="false">{t('no')}</option></select>
              : <input type={field.type === 'relation' ? 'number' : field.type} step={field.type === 'number' ? 'any' : undefined} value={field.type === 'date' && form[field.name] ? String(form[field.name]).slice(0, 10) : form[field.name] ?? ''} onChange={(e) => set(field.name, e.target.value)} />}
    </label>)}</div>
    <div className="modal-actions"><Button type="button" variant="soft" onClick={onCancel}>{t('cancel')}</Button><Button type="submit" disabled={busy}>{busy ? t('loading') : t('save')}</Button></div>
  </form>
}

function Modal({ title, close, children }) { return <div className="modal-overlay" onMouseDown={(event) => event.target === event.currentTarget && close()}><section className="modal-panel"><div className="modal-head"><h2>{title}</h2><button className="icon-button" onClick={close}>×</button></div>{children}</section></div> }

export function ReportCardItems({ items, readOnly = false, onChanged }) {
  const { t } = useTranslation()
  const { user } = useAuth()
  const assignmentsQuery = useQuery({ queryKey: ['teacher-report-card-subject-labels'], enabled: user?.role === 'TEACHER' && items.some((item) => !item.subject?.name), queryFn: async () => unwrapCollection((await api.get('/teacher/assignments')).data).data })
  const subjectNames = Object.fromEntries((assignmentsQuery.data || []).flatMap((assignment) => assignment.class_subject?.subject ? [[assignment.class_subject.subject.id, assignment.class_subject.subject.name]] : []))
  const [values, setValues] = useState(() => Object.fromEntries(items.map((item) => [item.id, item.teacher_comment || ''])))
  const [errors, setErrors] = useState({})
  const mutation = useMutation({ mutationFn: ({ id, teacher_comment }) => api.patch(`/report-card-items/${id}`, { teacher_comment }), onSuccess: (_, vars) => { setErrors((state) => ({ ...state, [vars.id]: '' })); onChanged?.() }, onError: (e, vars) => setErrors((state) => ({ ...state, [vars.id]: apiMessage(e).message })) })
  return <section className="report-items"><h3>{t('reportCardItems')}</h3>{items.map((item) => <div className="report-item" key={item.id}><div className="report-item-heading"><b>{item.subject?.name || subjectNames[item.subject_id] || `${t('subjects')} #${item.subject_id}`}</b><span>{item.average ?? item.score ?? '—'}</span></div><div className="report-item-details"><span>{t('coefficient')}: {item.coefficient ?? '—'}</span><span>{t('rank')}: {item.rank ?? '—'}</span></div><textarea value={values[item.id] ?? ''} onChange={(e) => setValues({ ...values, [item.id]: e.target.value })} placeholder={t('teacherComment')} disabled={readOnly} /><div className="report-item-footer">{errors[item.id] && <small>{errors[item.id]}</small>}{!readOnly && <Button variant="soft" disabled={mutation.isPending} onClick={() => mutation.mutate({ id: item.id, teacher_comment: values[item.id] ?? '' })}>{t('updateComment')}</Button>}</div></div>)}</section>
}

export default function ResourcePage({ isUserRoute = false }) {
  const { t } = useTranslation()
  const params = useParams()
  const queryClient = useQueryClient()
  const { user } = useAuth()
  const key = isUserRoute ? 'users' : params.resource
  const resource = resources.find((item) => item.key === key || item.endpoint === key)
  const path = isUserRoute ? '/users' : `/${resource?.endpoint || key}`
  const wrapper = isUserRoute ? null : resource?.wrapper
  const readOnly = resource?.readOnly || resource?.fields.length === 0
  const canCreate = !['users'].includes(resource?.key) && !readOnly
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [modal, setModal] = useState(null)
  const [activeError, setActiveError] = useState('')
  const [toast, setToast] = useState('')
  const listQuery = useQuery({ queryKey: ['admin-resource', path, page], queryFn: async () => unwrapCollection((await api.get(path, { params: { page } })).data, wrapper), placeholderData: (previous) => previous })
  const rows = listQuery.data?.data || []
  const visibleRows = useMemo(() => { const q = search.trim().toLowerCase(); if (!q) return rows; return rows.filter((row) => JSON.stringify(row).toLowerCase().includes(q)) }, [rows, search])
  const mutation = useMutation({ mutationFn: async ({ kind, id, body }) => {
    if (kind === 'create') return api.post(path, body)
    if (kind === 'update') return api.patch(`${path}/${id}`, body)
    if (kind === 'delete') return api.delete(`${path}/${id}`)
    if (kind === 'publish') return api.post(`/report-cards/${id}/publish`)
    return null
  }, onSuccess: (_, variables) => { queryClient.invalidateQueries({ queryKey: ['admin-resource', path] }); setModal(null); setActiveError(''); setToast(variables.kind === 'delete' ? t('deleted') : t('saved')); setTimeout(() => setToast(''), 2800) }, onError: (error) => setActiveError(apiMessage(error).message) })
  const detailQuery = useQuery({ queryKey: ['admin-detail', path, modal?.id], enabled: modal?.mode === 'view' && Boolean(modal?.id), queryFn: async () => (await api.get(`${path}/${modal.id}`)).data })
  if (!resource) return <PageHeading title={t('notFound')} description={t('notFoundBody')} />
  const title = isUserRoute ? t('users') : t(resource.label || resource.key)
  const description = t(`${resource.key}Desc`, { defaultValue: '' })
  const cols = [...new Set(['id', ...(resource.key === 'users' ? ['name','email','role','account_status','is_active'] : []), ...resource.fields.slice(0, 5).map((field) => field.name)])]
  const start = (mode, row) => { setActiveError(''); setModal({ mode, id: row?.id, initial: mode === 'edit' ? valuesFromRow(row) : {} }) }
  const deleteRow = (row) => { if (window.confirm(t('confirmDelete'))) mutation.mutate({ kind: 'delete', id: row.id }) }
  const format = (value) => value === true ? t('yes') : value === false ? t('no') : value === null ? '—' : typeof value === 'object' ? JSON.stringify(value) : String(value ?? '—')
  const responseItem = detailQuery.data ? Object.values(detailQuery.data).find((value) => value && typeof value === 'object' && !Array.isArray(value) && !('message' in value)) || detailQuery.data : null
  let formFields = resource.fields
  if (resource.key === 'grades' && modal?.mode === 'edit') formFields = [{ name: 'status', type: 'select', values: ['GRADED','ABSENT','EXCUSED','EXEMPTED'] }, { name: 'score', type: 'number' }, { name: 'reason', type: 'textarea' }]
  if (resource.key === 'gradeValidations') formFields = modal?.mode === 'edit' ? [{ name: 'status', type: 'select', values: ['APPROVED','REJECTED'] }, { name: 'comments', type: 'textarea' }] : [resource.fields[0], resource.fields[1]]
  if (resource.key === 'deliberationResults') formFields = modal?.mode === 'edit' ? [{ name: 'status', type: 'select', values: ['ACCEPTED','REJECTED'] }, { name: 'average', type: 'number' }, { name: 'comments', type: 'textarea' }] : [{ name: 'deliberation_id', type: 'relation', source: 'deliberations' }, { name: 'enrollment_id', type: 'relation', source: 'enrollments' }, { name: 'comments', type: 'textarea' }]
  if (resource.key === 'deliberations' && modal?.mode === 'create') formFields = resource.fields.map((field) => field.name === 'status' ? { ...field, values: ['DRAFT'] } : field)
  const formResource = { ...resource, fields: formFields }
  return <>
    <PageHeading title={title} description={description || t('dashboardIntro')} action={canCreate && <Button onClick={() => start('create')}><Plus size={17} />{t('create')}</Button>} />
    {resource.key === 'users' && <div className="info-callout"><strong>{t('profileLinking')}</strong><span>{t('profileLinkingHint')}</span></div>}
    {toast && <div className="toast-success">{toast}</div>}
    {listQuery.error && <Alert>{apiMessage(listQuery.error).message}</Alert>}
    <section className="panel data-panel"><div className="table-toolbar"><div className="searchbox"><Search size={16} /><input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={t('searchPlaceholder')} /><kbd>{visibleRows.length}</kbd></div><Button variant="soft" onClick={() => listQuery.refetch()}><RefreshCw size={15} />{t('refresh', { defaultValue: 'Refresh' })}</Button></div>
      {listQuery.isLoading ? <div className="loading-row">{t('loading')}</div> : visibleRows.length === 0 ? <EmptyState>{t('noRecords')}</EmptyState> : <div className="table-scroll"><table><thead><tr>{cols.map((col) => <th key={col}>{labelOf(t, col)}</th>)}<th>{t('actions')}</th></tr></thead><tbody>{visibleRows.map((row) => <tr key={row.id}>{cols.map((col) => <td key={col}>{format(relatedDisplay(row, col, row[col]))}</td>)}<td><div className="row-actions"><button className="icon-button" title={t('view')} onClick={() => start('view', row)}><Eye size={16} /></button>{!readOnly && resource.key !== 'reportCards' && <button className="icon-button" title={t('edit')} onClick={() => start('edit', row)}><Pencil size={16} /></button>}{resource.key === 'reportCards' && row.status === 'DRAFT' && <button className="icon-button accent" title={t('publish')} onClick={() => { if (window.confirm(`${t('publish')} #${row.id}?`)) mutation.mutate({ kind: 'publish', id: row.id }) }}><Upload size={16} /></button>}{!readOnly && !['gradeValidations'].includes(resource.key) && <button className="icon-button danger" title={t('delete')} disabled={resource.key === 'reportCards' && row.status !== 'DRAFT'} onClick={() => deleteRow(row)}><Trash2 size={16} /></button>}</div></td></tr>)}</tbody></table></div>}
      <Pagination page={listQuery.data?.current_page || page} lastPage={listQuery.data?.last_page || 1} total={listQuery.data?.total || 0} onChange={(next) => setPage(next)} />
    </section>
    {modal && <Modal title={modal.mode === 'view' ? t('details') : modal.mode === 'edit' ? t('edit') : t('create')} close={() => setModal(null)}>{modal.mode === 'view' ? (detailQuery.isLoading ? <p>{t('loading')}</p> : responseItem ? <><div className="detail-grid">{Object.entries(responseItem).filter(([key]) => !['created_at','updated_at'].includes(key) && typeof responseItem[key] !== 'object').map(([key, value]) => <div className="detail-cell" key={key}><span>{labelOf(t, key)}</span><b>{format(relatedDisplay(responseItem, key, value))}</b></div>)}</div>{resource.key === 'reportCards' && Array.isArray(responseItem.report_card_items) && <ReportCardItems items={responseItem.report_card_items} readOnly={responseItem.status !== 'DRAFT'} onChanged={() => queryClient.invalidateQueries({ queryKey: ['admin-detail', path, modal?.id] })} />}</> : <p>{t('selectRecord')}</p>) : <ResourceForm resource={formResource} initial={modal.initial} onCancel={() => setModal(null)} busy={mutation.isPending} error={activeError} onSave={(body) => mutation.mutate({ kind: modal.mode === 'create' ? 'create' : 'update', id: modal.id, body })} />}</Modal>}
  </>
}
