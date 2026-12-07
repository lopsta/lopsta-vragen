import React, { useState } from 'react';
import { Alert, Box, Button, Card, CardContent, Container, Stack, TextField, Typography } from '@mui/material';
import { useDispatch } from 'react-redux';
import { useNavigate } from 'react-router-dom';
import { setSession } from '../app/store';
import { api } from '../services/api';
import AppIcon from '../components/AppIcon';

export default function AdminLogin() {
  const dispatch = useDispatch(); const navigate = useNavigate();
  const [username,setUsername]=useState('admin'); const [password,setPassword]=useState(''); const [error,setError]=useState(''); const [busy,setBusy]=useState(false);
  const submit=async e=>{e.preventDefault();setBusy(true);setError('');try{const r=await api('/api/admin/login',{method:'POST',body:{username,password}});dispatch(setSession(r));navigate('/admin');}catch(err){setError(err.message);}finally{setBusy(false);}};
  return <Container maxWidth="sm"><Box sx={{minHeight:'100vh',display:'grid',placeItems:'center',py:4}}><Card sx={{width:'100%'}}><CardContent sx={{p:4}}><Stack spacing={3} component="form" onSubmit={submit}>
    <Box><AppIcon name="lock" width={34}/><Typography variant="h4" sx={{mt:1}}>Administration</Typography><Typography color="text.secondary">Lokaler Administratorzugang</Typography></Box>
    {error&&<Alert severity="error">{error}</Alert>}<TextField label="Benutzername" value={username} onChange={e=>setUsername(e.target.value)} autoComplete="username" required/><TextField label="Passwort" type="password" value={password} onChange={e=>setPassword(e.target.value)} autoComplete="current-password" required/>
    <Button type="submit" variant="contained" disabled={busy}>{busy?'Anmeldung …':'Anmelden'}</Button>
  </Stack></CardContent></Card></Box></Container>;
}
