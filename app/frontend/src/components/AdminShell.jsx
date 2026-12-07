import React, { useEffect } from 'react';
import { AppBar, Box, Button, Container, Stack, Toolbar, Typography } from '@mui/material';
import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useDispatch, useSelector } from 'react-redux';
import { api } from '../services/api';
import { clearSession, setSession } from '../app/store';
import AppIcon from './AppIcon';

const nav=[['/admin','dashboard','Dashboard'],['/admin/surveys','survey','Umfragen']];
export default function AdminShell(){const auth=useSelector(s=>s.auth);const dispatch=useDispatch();const navigate=useNavigate();
  useEffect(()=>{if(!auth.checked)api('/api/admin/session').then(r=>dispatch(setSession(r))).catch(()=>dispatch(clearSession()));},[auth.checked,dispatch]);
  useEffect(()=>{if(auth.checked&&!auth.authenticated)navigate('/admin/login',{replace:true});},[auth,navigate]);
  const logout=async()=>{try{await api('/api/admin/logout',{method:'POST'});}finally{dispatch(clearSession());navigate('/admin/login');}};
  if(!auth.checked||!auth.authenticated)return null;
  return <><AppBar position="static" color="inherit" elevation={0} sx={{borderBottom:'1px solid',borderColor:'divider'}}><Toolbar><Stack direction="row" alignItems="center" spacing={1.5} sx={{flexGrow:1}}><AppIcon name="survey" width={28}/><Typography variant="h6">Survey System</Typography></Stack><Button startIcon={<AppIcon name="logout"/>} onClick={logout}>Abmelden</Button></Toolbar></AppBar>
  <Box sx={{borderBottom:'1px solid',borderColor:'divider',bgcolor:'background.paper'}}><Container maxWidth="xl"><Stack direction="row" spacing={1}>{nav.map(([to,icon,label])=><Button key={to} component={NavLink} to={to} end={to==='/admin'} startIcon={<AppIcon name={icon}/>} sx={{borderRadius:0,py:1.5,'&.active':{borderBottom:'3px solid',borderColor:'primary.main'}}}>{label}</Button>)}</Stack></Container></Box>
  <Container maxWidth="xl" sx={{py:4}}><Outlet/></Container></>;
}
